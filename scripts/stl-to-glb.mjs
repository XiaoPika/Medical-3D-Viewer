import fs from 'fs/promises';
import path from 'path';
import * as THREE from 'three';
import { STLLoader } from 'three/examples/jsm/loaders/STLLoader.js';
import { BufferGeometryUtils } from 'three/examples/jsm/utils/BufferGeometryUtils.js';
import { TessellateModifier } from 'three/examples/jsm/modifiers/TessellateModifier.js';
import { Document, NodeIO, Accessor } from '@gltf-transform/core';

function parseArgs(argv) {
  const args = {};
  for (let i = 0; i < argv.length; i += 1) {
    const arg = argv[i];
    if (!arg.startsWith('--')) continue;
    const key = arg.slice(2);
    const next = argv[i + 1];
    if (next && !next.startsWith('--')) {
      args[key] = next;
      i += 1;
    } else {
      args[key] = '1';
    }
  }
  return args;
}

function toUint32Indices(geometry) {
  const position = geometry.getAttribute('position');
  if (!position) {
    throw new Error('geometry position attribute missing');
  }

  if (geometry.index) {
    return new Uint32Array(geometry.index.array);
  }

  const count = position.count;
  const indices = new Uint32Array(count);
  for (let i = 0; i < count; i += 1) {
    indices[i] = i;
  }
  return indices;
}

function quantizePositions(geometry, step) {
  if (!geometry || !geometry.getAttribute('position') || !Number.isFinite(step) || step <= 0) {
    return geometry;
  }

  const position = geometry.getAttribute('position');
  const arr = position.array;
  for (let i = 0; i < arr.length; i += 1) {
    arr[i] = Math.round(arr[i] / step) * step;
  }
  position.needsUpdate = true;
  return geometry;
}

function smoothGeometry(geometry, iterations, strength) {
  if (!geometry || !geometry.getAttribute('position') || iterations <= 0 || strength <= 0) {
    return geometry;
  }

  const position = geometry.getAttribute('position');
  const vertexCount = position.count;
  const source = position.array;
  const adjacency = Array.from({ length: vertexCount }, () => new Set());
  const indices = geometry.index ? geometry.index.array : null;

  if (indices) {
    for (let i = 0; i < indices.length; i += 3) {
      const a = indices[i];
      const b = indices[i + 1];
      const c = indices[i + 2];
      adjacency[a].add(b); adjacency[a].add(c);
      adjacency[b].add(a); adjacency[b].add(c);
      adjacency[c].add(a); adjacency[c].add(b);
    }
  } else {
    for (let i = 0; i < vertexCount; i += 3) {
      const a = i;
      const b = i + 1;
      const c = i + 2;
      if (c >= vertexCount) break;
      adjacency[a].add(b); adjacency[a].add(c);
      adjacency[b].add(a); adjacency[b].add(c);
      adjacency[c].add(a); adjacency[c].add(b);
    }
  }

  let current = new Float32Array(source);
  for (let iter = 0; iter < iterations; iter += 1) {
    const next = new Float32Array(current);
    for (let v = 0; v < vertexCount; v += 1) {
      const neighbors = adjacency[v];
      if (!neighbors || neighbors.size === 0) continue;
      let sx = 0, sy = 0, sz = 0;
      neighbors.forEach((n) => {
        const ni = n * 3;
        sx += current[ni];
        sy += current[ni + 1];
        sz += current[ni + 2];
      });
      const inv = 1 / neighbors.size;
      const vi = v * 3;
      next[vi] = current[vi] * (1 - strength) + (sx * inv) * strength;
      next[vi + 1] = current[vi + 1] * (1 - strength) + (sy * inv) * strength;
      next[vi + 2] = current[vi + 2] * (1 - strength) + (sz * inv) * strength;
    }
    current = next;
  }

  position.array.set(current);
  position.needsUpdate = true;
  return geometry;
}

function tessellateGeometry(geometry, diagonal, ratio, maxIterations) {
  if (!geometry || !Number.isFinite(diagonal) || diagonal <= 0 || !Number.isFinite(ratio) || ratio <= 0) {
    return geometry;
  }

  const edgeLength = Math.max(diagonal * ratio, 0.001);
  const modifier = new TessellateModifier(edgeLength, Math.max(1, Math.min(maxIterations, 3)));
  return modifier.modify(geometry);
}

async function main() {
  const args = parseArgs(process.argv.slice(2));
  const input = args.input;
  const output = args.output;
  const colorHex = args.color || '#d9e2f2';
  const name = args.name || 'Model';
  const tolerance = Number(args.tolerance || '0.0001');
  const smoothIterations = Number(args['smooth-iterations'] || '4');
  const smoothStrength = Number(args['smooth-strength'] || '0.18');
  const tessellateRatio = Number(args['tessellate-ratio'] || '0.018');
  const tessellateIterations = Number(args['tessellate-iterations'] || '2');

  if (!input || !output) {
    throw new Error('missing --input or --output');
  }

  const raw = await fs.readFile(input);
  const arrayBuffer = raw.buffer.slice(raw.byteOffset, raw.byteOffset + raw.byteLength);
  const loader = new STLLoader();

  let geometry = loader.parse(arrayBuffer);
  geometry.computeBoundingBox();
  const bbox = geometry.boundingBox;
  const size = bbox ? bbox.getSize(new THREE.Vector3()) : new THREE.Vector3(1, 1, 1);
  const diagonal = Math.max(size.length(), 1);
  const weldTolerance = Math.max(tolerance, diagonal * 1e-5);

  geometry.deleteAttribute('normal');
  geometry = tessellateGeometry(geometry, diagonal, tessellateRatio, tessellateIterations);
  geometry = quantizePositions(geometry, weldTolerance);
  geometry = BufferGeometryUtils.mergeVertices(geometry, weldTolerance);
  geometry = smoothGeometry(geometry, smoothIterations, smoothStrength);
  geometry = BufferGeometryUtils.mergeVertices(geometry, weldTolerance);
  geometry.computeVertexNormals();
  geometry.normalizeNormals();
  geometry.computeBoundingBox();
  geometry.computeBoundingSphere();

  const positions = geometry.getAttribute('position');
  const normals = geometry.getAttribute('normal');

  if (!positions || !normals) {
    throw new Error('failed to build geometry attributes');
  }

  const indices = toUint32Indices(geometry);
  const color = new THREE.Color(colorHex);

  const document = new Document();
  const buffer = document.createBuffer();

  const positionAccessor = document.createAccessor('POSITION')
    .setType(Accessor.Type.VEC3)
    .setBuffer(buffer)
    .setArray(new Float32Array(positions.array));

  const normalAccessor = document.createAccessor('NORMAL')
    .setType(Accessor.Type.VEC3)
    .setBuffer(buffer)
    .setArray(new Float32Array(normals.array));

  const indexAccessor = document.createAccessor('INDICES')
    .setType(Accessor.Type.SCALAR)
    .setBuffer(buffer)
    .setArray(indices);

  const material = document.createMaterial(name + '-material')
    .setBaseColorFactor([color.r, color.g, color.b, 1])
    .setMetallicFactor(0.05)
    .setRoughnessFactor(0.58)
    .setDoubleSided(false);

  const primitive = document.createPrimitive()
    .setAttribute('POSITION', positionAccessor)
    .setAttribute('NORMAL', normalAccessor)
    .setIndices(indexAccessor)
    .setMaterial(material);

  const mesh = document.createMesh(name).addPrimitive(primitive);
  const node = document.createNode(name).setMesh(mesh);
  document.createScene('Scene').addChild(node);

  await fs.mkdir(path.dirname(output), { recursive: true });

  const io = new NodeIO();
  const glb = await io.writeBinary(document);
  await fs.writeFile(output, Buffer.from(glb));

  const stats = await fs.stat(output);
  process.stdout.write(JSON.stringify({ ok: true, output, size: stats.size }));
}

main().catch((error) => {
  process.stderr.write(error && error.stack ? error.stack : String(error));
  process.exit(1);
});
