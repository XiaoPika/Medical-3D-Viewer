
window.Med3DViewer = window.Med3DViewer || {
    bootstrap: function (options) {
        return new ViewerApp(options || {});
    }
};

function ViewerApp(options) {
    this.options = options || {};
    this.scene = null;
    this.camera = null;
    this.renderer = null;
    this.loader = null;
    this.group = null;
    this.controls = null;
    this.container = document.getElementById('viewer-canvas');
    this.loading = document.getElementById('viewer-loading');
    this.modelList = document.getElementById('viewer-model-list');
    this.stage = document.querySelector('.viewer-stage');
    this.modelItems = [];
    this.noteModal = document.getElementById('viewer-note-modal');
    this.noteContent = document.getElementById('viewer-note-content');
    this.lastFocusedElement = null;

    this.backgrounds = ['dark', 'clinical'];
    this.bgIndex = 0;
    this.lightPresets = [0.75, 1.0, 1.3];
    this.lightIndex = 0;
    this.ambientLight = null;
    this.dirLight = null;
    this.initCamPos = null;
    this.initGroupPos = null;
    this.modelMaxDim = 100;
    this.dragState = null;
    this.touchState = null;

    this.pollTimer = null;
    this.needsRender = false;
    this.dampingFrames = 0;
    this.rafId = 0;
    this.renderScale = 1;
    this.performanceMode = this.detectPerformanceMode();
}

ViewerApp.prototype.detectPerformanceMode = function () {
    var cores = Number(navigator.hardwareConcurrency || 0);
    var memory = Number(navigator.deviceMemory || 0);
    var lowPerf = false;

    if (cores > 0 && cores <= 4) { lowPerf = true; }
    if (memory > 0 && memory <= 4) { lowPerf = true; }

    return lowPerf ? 'low' : 'standard';
};

ViewerApp.prototype.init = function () {
    this.setLoading('正在检查模型预处理状态...');
    this.initNoteModal();
    this.fetchAndHandleState();
};

ViewerApp.prototype.initNoteModal = function () {
    var self = this;
    if (!this.noteModal || !this.noteContent) { return; }

    this.noteContent.textContent = (this.options.description || '').trim() !== ''
        ? String(this.options.description)
        : '当前病例未填写备注说明。';

    this.noteModal.addEventListener('click', function (e) {
        if (e.target === self.noteModal) {
            self.closeNoteModal();
        }
    });
};

ViewerApp.prototype.toggleNoteModal = function () {
    if (!this.noteModal) { return; }

    var hidden = this.noteModal.classList.contains('viewer-note-modal--hidden');
    if (hidden) {
        this.lastFocusedElement = document.activeElement;
        this.noteModal.classList.remove('viewer-note-modal--hidden');
        this.noteModal.setAttribute('aria-hidden', 'false');
        this.noteModal.inert = false;
        var closeBtn = this.noteModal.querySelector('[data-action="close-note-modal"]');
        if (closeBtn) { closeBtn.focus(); }
        return;
    }

    this.closeNoteModal();
};

ViewerApp.prototype.closeNoteModal = function () {
    if (!this.noteModal) { return; }

    var target = this.lastFocusedElement;
    if (target && typeof target.focus === 'function') {
        target.focus();
    }

    this.noteModal.classList.add('viewer-note-modal--hidden');
    this.noteModal.setAttribute('aria-hidden', 'true');
    this.noteModal.inert = true;
};

ViewerApp.prototype.fetchAndHandleState = function () {
    var self = this;

    this.fetchModels()
        .then(function (payload) { self.handleViewerPayload(payload || {}); })
        .catch(function (err) { self.setLoading('3D 查看器加载失败：' + err.message); });
};

ViewerApp.prototype.handleViewerPayload = function (payload) {
    var status = payload.status || 'empty';
    var pollMs = Number(payload.poll_interval_ms || this.options.processingPollMs || 5000) || 5000;

    this.clearPolling();

    if (status === 'processing') {
        this.renderModelPanel([]);
        this.setLoading(payload.message || '目前暂无可展示的模型，原因：模型预处理中，请稍后刷新页面。');
        this.schedulePolling(pollMs);
        return;
    }

    if (status === 'failed') {
        this.renderModelPanel([]);
        this.setLoading(payload.message || '目前暂无可展示的模型，原因：模型预处理失败，请联系管理员核对。');
        return;
    }

    if (status === 'empty') {
        this.renderModelPanel([]);
        this.setLoading(payload.message || '目前暂无可展示的模型。');
        return;
    }

    if (status !== 'ready') {
        this.renderModelPanel([]);
        this.setLoading('目前暂无可展示的模型。');
        return;
    }

    this.bootstrapReadyViewer(payload.models || []);
};

ViewerApp.prototype.bootstrapReadyViewer = function (models) {
    var self = this;
    if (!models.length) {
        this.renderModelPanel([]);
        this.setLoading('目前暂无可展示的模型。');
        return;
    }

    this.setLoading('正在加载 3D 引擎...');

    this.loadDeps()
        .then(function () {
            self.setupScene();
            self.renderModelPanel(models);
            self.setLoading('正在加载模型数据...');
            return self.loadModels(models);
        })
        .then(function () {
            if (self.loading) { self.loading.style.display = 'none'; }
            self.requestRender(2);
        })
        .catch(function (err) {
            self.setLoading('3D 查看器加载失败：' + err.message);
        });
};

ViewerApp.prototype.schedulePolling = function (delay) {
    var self = this;
    this.pollTimer = window.setTimeout(function () { self.fetchAndHandleState(); }, delay);
};

ViewerApp.prototype.clearPolling = function () {
    if (this.pollTimer) {
        clearTimeout(this.pollTimer);
        this.pollTimer = null;
    }
};

ViewerApp.prototype.loadDeps = function () {
    var self = this;
    if (window.THREE && window.THREE.GLTFLoader && window.THREE.OrbitControls) {
        return Promise.resolve();
    }

    return this.loadScript('/assets/js/three.min.js')
        .then(function () { return self.loadScript('/assets/js/GLTFLoader.js'); })
        .then(function () { return self.loadScript('/assets/js/OrbitControls.js'); });
};

ViewerApp.prototype.loadScript = function (src) {
    return new Promise(function (resolve, reject) {
        if (document.querySelector('script[data-src="' + src + '"]')) { resolve(); return; }

        var script = document.createElement('script');
        script.src = src;
        script.async = true;
        script.setAttribute('data-src', src);
        script.onload = resolve;
        script.onerror = function () { reject(new Error('脚本加载失败：' + src)); };
        document.head.appendChild(script);
    });
};

ViewerApp.prototype.setupScene = function () {
    var W = this.container.clientWidth || window.innerWidth;
    var H = this.container.clientHeight || (window.innerHeight - 152);
    var THREE = window.THREE;
    var maxPixelRatio = Number(this.options.maxPixelRatio || 1.25) || 1.25;

    if (this.performanceMode === 'low') {
        maxPixelRatio = Math.min(maxPixelRatio, 1);
        this.renderScale = 0.82;
    } else {
        this.renderScale = 1;
    }

    this.scene = new THREE.Scene();
    this.camera = new THREE.PerspectiveCamera(45, W / H, 0.1, 10000);
    this.camera.position.set(0, 0, 300);

    this.renderer = new THREE.WebGLRenderer({
        antialias: this.performanceMode !== 'low',
        alpha: true,
        powerPreference: this.performanceMode === 'low' ? 'low-power' : 'high-performance'
    });
    this.renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, maxPixelRatio));
    this.renderer.setSize(Math.max(1, Math.floor(W * this.renderScale)), Math.max(1, Math.floor(H * this.renderScale)), false);
    this.renderer.domElement.style.width = '100%';
    this.renderer.domElement.style.height = '100%';
    this.renderer.sortObjects = true;
    this.container.innerHTML = '';
    this.container.appendChild(this.renderer.domElement);

    this.group = new THREE.Group();
    this.scene.add(this.group);

    this.ambientLight = new THREE.AmbientLight(0xffffff, this.lightPresets[this.lightIndex]);
    this.scene.add(this.ambientLight);
    this.dirLight = new THREE.DirectionalLight(0xffffff, this.lightPresets[this.lightIndex] + 0.12);
    this.dirLight.position.set(1, 2, 3).normalize();
    this.scene.add(this.dirLight);

    this.loader = new THREE.GLTFLoader();
    this._applyBackground();

    if (THREE.OrbitControls) {
        var ctrl = new THREE.OrbitControls(this.camera, this.renderer.domElement);
        ctrl.enableDamping = this.performanceMode !== 'low';
        ctrl.dampingFactor = 0.08;
        ctrl.enableRotate = false;
        ctrl.enablePan = false;
        ctrl.enableZoom = true;
        ctrl.zoomSpeed = this.performanceMode === 'low' ? 0.38 : 0.5;
        ctrl.mouseButtons = {
            LEFT: -1,
            MIDDLE: -1,
            RIGHT: THREE.MOUSE.DOLLY
        };
        ctrl.touches = {
            ONE: -1,
            TWO: -1
        };
        ctrl.minDistance = 10;
        ctrl.maxDistance = 5000;
        this.controls = ctrl;

        var self = this;
        this.controls.addEventListener('change', function () {
            self.requestRender(self.performanceMode === 'low' ? 3 : 8);
        });
    }

    this.bindPointerEvents();
    this.bindTouchEvents();
    window.addEventListener('resize', this.onResize.bind(this));
};

ViewerApp.prototype.bindPointerEvents = function () {
    var self = this;
    var el = this.renderer.domElement;

    el.style.touchAction = 'none';
    el.addEventListener('contextmenu', function (e) { e.preventDefault(); });

    el.addEventListener('pointerdown', function (e) {
        if (e.pointerType === 'touch') { return; }
        if (e.button !== 0 && e.button !== 1) { return; }
        e.preventDefault();

        var rect = el.getBoundingClientRect();
        var mx = rect.width * 0.1;
        var my = rect.height * 0.1;
        var inCenter = (
            e.clientX > rect.left + mx && e.clientX < rect.right - mx &&
            e.clientY > rect.top + my && e.clientY < rect.bottom - my
        );

        self.dragState = {
            id: e.pointerId,
            mode: e.button === 1 ? 'pan' : (inCenter ? 'arcball' : 'roll'),
            prevX: e.clientX,
            prevY: e.clientY,
            prevNX: ((e.clientX - rect.left) / rect.width) * 2 - 1,
            prevNY: ((e.clientY - rect.top) / rect.height) * 2 - 1,
            cx: rect.left + rect.width / 2,
            cy: rect.top + rect.height / 2
        };

        el.setPointerCapture(e.pointerId);
        if (self.controls && self.dragState.mode !== 'pan') { self.controls.enabled = false; }
        self.requestRender(2);
    });

    el.addEventListener('pointermove', function (e) {
        if (!self.dragState || e.pointerId !== self.dragState.id) { return; }
        e.preventDefault();

        var ds = self.dragState;
        var rect = el.getBoundingClientRect();

        if (ds.mode === 'pan') {
            self.translateGroupByPixels(e.clientX - ds.prevX, e.clientY - ds.prevY, rect.width, rect.height);
        } else if (ds.mode === 'arcball') {
            var nx = ((e.clientX - rect.left) / rect.width) * 2 - 1;
            var ny = ((e.clientY - rect.top) / rect.height) * 2 - 1;
            var dx = nx - ds.prevNX;
            var dy = ny - ds.prevNY;

            if (Math.abs(dx) >= 1e-6 || Math.abs(dy) >= 1e-6) {
                var angle = Math.sqrt(dx * dx + dy * dy) * Math.PI;
                var axisCamera = new window.THREE.Vector3(dy, dx, 0).normalize();
                var axisWorld = axisCamera.clone().transformDirection(self.camera.matrixWorld);
                var deltaQuat = new window.THREE.Quaternion().setFromAxisAngle(axisWorld, angle);
                self.group.quaternion.premultiply(deltaQuat);
                ds.prevNX = nx;
                ds.prevNY = ny;
            }
        } else {
            var prevAngle = Math.atan2(ds.prevY - ds.cy, ds.prevX - ds.cx);
            var currAngle = Math.atan2(e.clientY - ds.cy, e.clientX - ds.cx);
            var delta = currAngle - prevAngle;
            if (delta > Math.PI) { delta -= 2 * Math.PI; }
            if (delta < -Math.PI) { delta += 2 * Math.PI; }
            var zAxis = new window.THREE.Vector3(0, 0, 1);
            var rollQuat = new window.THREE.Quaternion().setFromAxisAngle(zAxis, -delta);
            self.group.quaternion.premultiply(rollQuat);
        }

        ds.prevX = e.clientX;
        ds.prevY = e.clientY;
        self.requestRender(2);
    });

    el.addEventListener('pointerup', function (e) { self.releaseDrag(e.pointerId); });
    el.addEventListener('pointercancel', function (e) { self.releaseDrag(e.pointerId); });
};

ViewerApp.prototype.releaseDrag = function (pointerId) {
    if (this.dragState && this.dragState.id !== pointerId) {
        return;
    }
    this.dragState = null;
    if (this.controls) {
        this.controls.enabled = true;
    }
    this.requestRender(this.performanceMode === 'low' ? 2 : 8);
};

ViewerApp.prototype.bindTouchEvents = function () {
    var self = this;
    var el = this.renderer.domElement;

    el.addEventListener('touchstart', function (e) {
        if (!e.touches || e.touches.length === 0) { return; }
        e.preventDefault();
        var rect = el.getBoundingClientRect();

        if (e.touches.length === 1) {
            var t = e.touches[0];
            self.touchState = {
                mode: 'rotate',
                prevNX: ((t.clientX - rect.left) / rect.width) * 2 - 1,
                prevNY: ((t.clientY - rect.top) / rect.height) * 2 - 1
            };
        } else if (e.touches.length >= 2) {
            var a = e.touches[0];
            var b = e.touches[1];
            self.touchState = {
                mode: 'pinchpan',
                prevDistance: self.touchDistance(a, b),
                prevCenterX: (a.clientX + b.clientX) / 2,
                prevCenterY: (a.clientY + b.clientY) / 2,
                viewportWidth: rect.width,
                viewportHeight: rect.height
            };
        }
    }, { passive: false });

    el.addEventListener('touchmove', function (e) {
        if (!self.touchState || !e.touches || e.touches.length === 0) { return; }
        e.preventDefault();
        var rect = el.getBoundingClientRect();

        if (self.touchState.mode === 'rotate' && e.touches.length === 1) {
            var t = e.touches[0];
            var nx = ((t.clientX - rect.left) / rect.width) * 2 - 1;
            var ny = ((t.clientY - rect.top) / rect.height) * 2 - 1;
            var dx = nx - self.touchState.prevNX;
            var dy = ny - self.touchState.prevNY;
            if (Math.abs(dx) >= 1e-6 || Math.abs(dy) >= 1e-6) {
                var angle = Math.sqrt(dx * dx + dy * dy) * Math.PI;
                var axisCamera = new window.THREE.Vector3(dy, dx, 0).normalize();
                var axisWorld = axisCamera.clone().transformDirection(self.camera.matrixWorld);
                var deltaQuat = new window.THREE.Quaternion().setFromAxisAngle(axisWorld, angle);
                self.group.quaternion.premultiply(deltaQuat);
                self.touchState.prevNX = nx;
                self.touchState.prevNY = ny;
                self.requestRender(2);
            }
            return;
        }

        if (e.touches.length >= 2) {
            var a = e.touches[0];
            var b = e.touches[1];
            var distance = self.touchDistance(a, b);
            var centerX = (a.clientX + b.clientX) / 2;
            var centerY = (a.clientY + b.clientY) / 2;

            if (self.touchState.mode !== 'pinchpan') {
                self.touchState = {
                    mode: 'pinchpan',
                    prevDistance: distance,
                    prevCenterX: centerX,
                    prevCenterY: centerY,
                    viewportWidth: rect.width,
                    viewportHeight: rect.height
                };
                return;
            }

            var ratio = self.touchState.prevDistance > 0 ? distance / self.touchState.prevDistance : 1;
            self.zoomByFactor(ratio);
            self.translateGroupByPixels(centerX - self.touchState.prevCenterX, centerY - self.touchState.prevCenterY, rect.width, rect.height);

            self.touchState.prevDistance = distance;
            self.touchState.prevCenterX = centerX;
            self.touchState.prevCenterY = centerY;
            self.requestRender(2);
        }
    }, { passive: false });

    el.addEventListener('touchend', function (e) {
        if (!e.touches || e.touches.length === 0) {
            self.touchState = null;
            return;
        }
        if (e.touches.length === 1) {
            var rect = el.getBoundingClientRect();
            var t = e.touches[0];
            self.touchState = {
                mode: 'rotate',
                prevNX: ((t.clientX - rect.left) / rect.width) * 2 - 1,
                prevNY: ((t.clientY - rect.top) / rect.height) * 2 - 1
            };
        }
    }, { passive: false });
};

ViewerApp.prototype.touchDistance = function (a, b) {
    var dx = a.clientX - b.clientX;
    var dy = a.clientY - b.clientY;
    return Math.sqrt(dx * dx + dy * dy);
};

ViewerApp.prototype.translateGroupByPixels = function (dx, dy, width, height) {
    if (!this.group || !this.camera) { return; }
    var scaleX = this.modelMaxDim / Math.max(width, 1) * 1.1;
    var scaleY = this.modelMaxDim / Math.max(height, 1) * 1.1;
    this.group.position.x += dx * scaleX;
    this.group.position.y -= dy * scaleY;
};

ViewerApp.prototype.zoomByFactor = function (ratio) {
    if (!this.camera || !this.controls) { return; }
    var offset = this.camera.position.clone().sub(this.controls.target);
    var current = offset.length();
    var next = current / Math.max(ratio, 0.01);
    next = Math.max(this.controls.minDistance || 10, Math.min(next, this.controls.maxDistance || 5000));
    offset.setLength(next);
    this.camera.position.copy(this.controls.target.clone().add(offset));
    this.camera.updateProjectionMatrix();
};

ViewerApp.prototype.fetchModels = function () {
    var ep = this.options.modelsEndpoint || '/viewer/models';
    var sep = ep.indexOf('?') === -1 ? '?' : '&';
    return fetch(ep + sep + 'token=' + encodeURIComponent(this.options.token || ''), {
        credentials: 'same-origin'
    }).then(function (r) {
        if (!r.ok) { throw new Error('模型元数据请求失败'); }
        return r.json();
    });
};

ViewerApp.prototype.loadModels = function (models) {
    var self = this;
    var loaded = [];
    var failed = [];

    return models.reduce(function (chain, model, index) {
        return chain.then(function () {
            self.setLoading('正在加载模型：' + (model.display_name || ('模型 ' + (index + 1))));
            return self.loadSingleModel(model).then(function (object3d) {
                loaded.push(object3d);
            }).catch(function (err) {
                failed.push((model.display_name || model.origin_filename || ('模型 ' + (index + 1))) + '：' + err.message);
            });
        });
    }, Promise.resolve()).then(function () {
        if (loaded.length) {
            self.fitCamera(loaded);
            self.requestRender(2);
        }
        if (failed.length) {
            self.setLoading('目前暂无可展示的模型。');
        }
    });
};

ViewerApp.prototype.loadSingleModel = function (model) {
    var self = this;
    return new Promise(function (resolve, reject) {
        if (!model.download_url) { reject(new Error('下载地址缺失')); return; }

        self.loader.load(model.download_url, function (gltf) {
            var root = (gltf && (gltf.scene || (gltf.scenes && gltf.scenes[0]))) || null;
            if (!root) { reject(new Error('GLB 场景为空')); return; }

            root.userData.model = model;
            root.visible = Number(model.is_visible_default || 0) === 1;

            var item = {
                id: Number(model.id),
                display_name: model.display_name,
                color_hex: model.color_hex || '#d9e2f2',
                default_color_hex: model.color_hex || '#d9e2f2',
                default_opacity: Math.max(0.1, Math.min(1, parseFloat(model.opacity) || 1)),
                visible: root.visible,
                mesh: root,
                current_mode: root.visible ? 'default' : 'hidden'
            };

            root.traverse(function (node) {
                if (!node.isMesh) { return; }
                if (node.geometry && !node.geometry.boundingBox) { node.geometry.computeBoundingBox(); }
                self.applyMaterialToMesh(node, item, item.current_mode);
            });

            self.group.add(root);
            self.modelItems.push(item);
            resolve(root);
        }, undefined, function () {
            reject(new Error('GLB 加载失败：' + (model.display_name || model.origin_filename || 'unknown')));
        });
    });
};

ViewerApp.prototype.getRenderColor = function (item) {
    var base = new window.THREE.Color(item.color_hex || '#d9e2f2');
    if (this.backgrounds[this.bgIndex] !== 'clinical') {
        return base;
    }

    var luminance = (0.2126 * base.r) + (0.7152 * base.g) + (0.0722 * base.b);
    if (luminance < 0.82) {
        return base;
    }

    return base.clone().lerp(new window.THREE.Color('#4b5563'), 0.32);
};

ViewerApp.prototype.createMaterial = function (item, mode, pass) {
    var THREE = window.THREE;
    var opacity = 1;
    if (mode === 'default') {
        opacity = item.default_opacity;
    } else if (mode === 'half') {
        opacity = Math.min(0.5, item.default_opacity < 0.5 ? 0.5 : item.default_opacity);
    } else if (mode === 'solid') {
        opacity = 1;
    }

    var transparent = opacity < 0.999;
    var side = pass === 'back' ? THREE.BackSide : THREE.FrontSide;
    var MaterialCtor = this.performanceMode === 'low' ? THREE.MeshLambertMaterial : THREE.MeshPhongMaterial;
    var renderColor = this.getRenderColor(item);
    var isBackPass = pass === 'back';
    var resolvedOpacity = transparent
        ? (isBackPass ? Math.max(0.06, opacity * 0.92) : opacity)
        : opacity;

    return new MaterialCtor({
        color: renderColor,
        transparent: transparent,
        opacity: resolvedOpacity,
        depthWrite: transparent ? isBackPass : true,
        side: side,
        depthTest: true,
        polygonOffset: transparent,
        polygonOffsetFactor: isBackPass ? 1 : 0,
        polygonOffsetUnits: isBackPass ? 1 : 0,
        premultipliedAlpha: transparent,
        shininess: MaterialCtor === THREE.MeshPhongMaterial ? (transparent ? 10 : 8) : undefined,
        specular: MaterialCtor === THREE.MeshPhongMaterial ? (transparent ? new THREE.Color('#1f2937') : new THREE.Color('#111827')) : undefined
    });
};

ViewerApp.prototype.removeTransparentHelper = function (mesh) {
    if (!mesh || !mesh.children || !mesh.children.length) {
        return;
    }
    for (var i = mesh.children.length - 1; i >= 0; i--) {
        var child = mesh.children[i];
        if (child && child.userData && child.userData.transparentHelper === true) {
            mesh.remove(child);
        }
    }
};

ViewerApp.prototype.applyMaterialToMesh = function (mesh, item, mode) {
    if (mesh.userData && mesh.userData.transparentHelper === true) {
        return;
    }

    var transparent = mode !== 'hidden' && (((mode === 'default' || mode === 'half') && item.default_opacity < 0.999) || mode === 'half');

    this.removeTransparentHelper(mesh);

    if (transparent) {
        mesh.material = this.createMaterial(item, mode, 'front');
        mesh.renderOrder = 21;

        var helper = new window.THREE.Mesh(mesh.geometry, this.createMaterial(item, mode, 'back'));
        helper.userData.transparentHelper = true;
        helper.renderOrder = 20;
        helper.raycast = function () { return null; };
        mesh.add(helper);
    } else {
        mesh.material = this.createMaterial(item, mode, 'single');
        mesh.renderOrder = 0;
    }

    mesh.visible = mode !== 'hidden';
};

ViewerApp.prototype.applyItemMode = function (item, mode) {
    item.current_mode = mode;
    item.visible = mode !== 'hidden';
    item.mesh.visible = mode !== 'hidden';
    var self = this;
    item.mesh.traverse(function (node) {
        if (!node.isMesh) { return; }
        self.applyMaterialToMesh(node, item, mode);
    });
};

ViewerApp.prototype.cycleModelOpacity = function (modelId) {
    var item = this.findModelItem(modelId);
    if (!item) { return; }

    var nextMode = 'half';
    if (item.current_mode === 'default') { nextMode = 'half'; }
    else if (item.current_mode === 'half') { nextMode = 'hidden'; }
    else if (item.current_mode === 'hidden') { nextMode = 'solid'; }
    else if (item.current_mode === 'solid') { nextMode = item.default_opacity < 0.999 ? 'default' : 'half'; }

    this.applyItemMode(item, nextMode);
    this.renderModelPanelFromItems();
    this.requestRender(1);
};

ViewerApp.prototype.updateModelColor = function (modelId, colorHex) {
    var item = this.findModelItem(modelId);
    if (!item) { return; }
    item.color_hex = colorHex || item.color_hex;
    this.applyItemMode(item, item.current_mode || 'default');
    this.renderModelPanelFromItems();
    this.requestRender(1);
};

ViewerApp.prototype.findModelItem = function (modelId) {
    for (var i = 0; i < this.modelItems.length; i++) {
        if (this.modelItems[i].id === modelId) { return this.modelItems[i]; }
    }
    return null;
};

ViewerApp.prototype.getOpacityLabel = function (item) {
    if (item.current_mode === 'hidden') { return '当前：隐藏；点击后切换为完全不透明'; }
    if (item.current_mode === 'half') { return '当前：半透明；点击后切换为隐藏'; }
    if (item.current_mode === 'solid') {
        return item.default_opacity < 0.999 ? '当前：完全不透明；点击后切换为默认透明度' : '当前：完全不透明；点击后切换为半透明';
    }
    return '当前：默认透明度；点击后切换为半透明';
};

ViewerApp.prototype.fitCamera = function (objects) {
    if (!objects.length) { return; }

    var THREE = window.THREE;
    this.group.position.set(0, 0, 0);

    var centerSum = new THREE.Vector3();
    var centerCount = 0;
    objects.forEach(function (root) {
        root.traverse(function (node) {
            if (!node.isMesh || !node.geometry) { return; }
            if (!node.geometry.boundingBox) { node.geometry.computeBoundingBox(); }
            var localCenter = new THREE.Vector3();
            node.geometry.boundingBox.getCenter(localCenter);
            localCenter.applyMatrix4(node.matrix);
            centerSum.add(localCenter);
            centerCount++;
        });
    });

    if (centerCount > 0) {
        centerSum.divideScalar(centerCount);
        objects.forEach(function (root) {
            root.position.x -= centerSum.x;
            root.position.y -= centerSum.y;
            root.position.z -= centerSum.z;
        });
    }

    var sizeBox = new THREE.Box3();
    objects.forEach(function (root) {
        root.updateMatrixWorld(true);
        sizeBox.union(new THREE.Box3().setFromObject(root));
    });

    var size = new THREE.Vector3();
    sizeBox.getSize(size);
    this.modelMaxDim = Math.max(size.x, size.y, size.z) || 100;

    var dist = this.modelMaxDim * 2.2;
    this.camera.position.set(0, 0, dist);
    this.camera.near = this.modelMaxDim * 0.005;
    this.camera.far = this.modelMaxDim * 200;
    this.camera.lookAt(0, 0, 0);
    this.camera.updateProjectionMatrix();
    this.initCamPos = this.camera.position.clone();
    this.initGroupPos = this.group.position.clone();

    if (this.controls) {
        this.controls.target.set(0, 0, 0);
        this.controls.minDistance = this.modelMaxDim * 0.12;
        this.controls.maxDistance = this.modelMaxDim * 16;
        this.controls.update();
    }
};

ViewerApp.prototype.renderModelPanel = function (models) {
    this.modelItems = [];
    if (!window.Med3DModelPanel || !this.modelList) { return; }

    var self = this;
    window.Med3DModelPanel.render(this.modelList, models.map(function (m) {
        return {
            id: Number(m.id),
            display_name: m.display_name,
            color_hex: m.color_hex,
            opacity_label: '当前：默认透明度；点击后切换为半透明'
        };
    }), {
        onCycleOpacity: function (id) { self.cycleModelOpacity(id); },
        onColorChange: function (id, color) { self.updateModelColor(id, color); }
    });
};

ViewerApp.prototype.renderModelPanelFromItems = function () {
    if (!window.Med3DModelPanel || !this.modelList) { return; }
    var self = this;
    window.Med3DModelPanel.render(this.modelList, this.modelItems.map(function (item) {
        return {
            id: item.id,
            display_name: item.display_name,
            color_hex: item.color_hex,
            opacity_label: self.getOpacityLabel(item)
        };
    }), {
        onCycleOpacity: function (id) { self.cycleModelOpacity(id); },
        onColorChange: function (id, color) { self.updateModelColor(id, color); }
    });
};

ViewerApp.prototype.requestRender = function (frames) {
    this.needsRender = true;
    if (typeof frames === 'number' && frames > this.dampingFrames) {
        this.dampingFrames = frames;
    }
    this.ensureRenderLoop();
};

ViewerApp.prototype.ensureRenderLoop = function () {
    if (this.rafId) { return; }
    var self = this;
    var step = function () {
        self.rafId = 0;
        if (self.controls && self.controls.enableDamping) {
            self.controls.update();
        }
        if (self.needsRender && self.renderer && self.scene && self.camera) {
            self.renderer.render(self.scene, self.camera);
            self.needsRender = false;
        }
        var keepAlive = !!self.dragState || !!self.touchState || self.dampingFrames > 0 || self.needsRender;
        if (self.dampingFrames > 0) {
            self.dampingFrames--;
            self.needsRender = true;
        }
        if (keepAlive) {
            self.rafId = requestAnimationFrame(step);
        }
    };
    this.rafId = requestAnimationFrame(step);
};

ViewerApp.prototype.onResize = function () {
    if (!this.renderer || !this.camera || !this.container) { return; }
    var W = this.container.clientWidth || window.innerWidth;
    var H = this.container.clientHeight || (window.innerHeight - 152);
    this.camera.aspect = W / H;
    this.camera.updateProjectionMatrix();
    this.renderer.setSize(Math.max(1, Math.floor(W * this.renderScale)), Math.max(1, Math.floor(H * this.renderScale)), false);
    this.requestRender(1);
};

ViewerApp.prototype.setLoading = function (text) {
    if (!this.loading) { return; }
    this.loading.innerText = text;
    this.loading.style.display = 'flex';
};

ViewerApp.prototype.toggleModelVisibility = function (modelId, visible) {
    var item = this.findModelItem(modelId);
    if (!item) { return; }
    this.applyItemMode(item, visible ? 'default' : 'hidden');
    this.renderModelPanelFromItems();
    this.requestRender(1);
};

ViewerApp.prototype.resetView = function () {
    if (this.initCamPos) {
        this.camera.position.copy(this.initCamPos);
        this.camera.lookAt(0, 0, 0);
    }
    if (this.initGroupPos && this.group) {
        this.group.position.copy(this.initGroupPos);
    }
    if (this.controls) {
        this.controls.target.set(0, 0, 0);
        this.controls.update();
    }
    if (this.group) {
        this.group.quaternion.set(0, 0, 0, 1);
    }
    for (var i = 0; i < this.modelItems.length; i++) {
        var item = this.modelItems[i];
        this.applyItemMode(item, item.visible ? item.current_mode : 'hidden');
    }
    this.requestRender(this.performanceMode === 'low' ? 2 : 8);
};

ViewerApp.prototype.toggleBackground = function () {
    this.bgIndex = (this.bgIndex + 1) % this.backgrounds.length;
    this._applyBackground();
    for (var i = 0; i < this.modelItems.length; i++) {
        this.applyItemMode(this.modelItems[i], this.modelItems[i].current_mode);
    }
    this.requestRender(1);
};

ViewerApp.prototype._applyBackground = function () {
    if (!this.scene || !this.renderer || !this.container) { return; }
    var preset = this.backgrounds[this.bgIndex];
    var canvas = this.renderer.domElement;

    if (this.stage) {
        this.stage.classList.toggle('viewer-stage--clinical', preset === 'clinical');
    }

    if (preset === 'dark') {
        this.scene.background = new window.THREE.Color('#0f172a');
        this.renderer.setClearColor(0x0f172a, 1);
        this.container.style.background = '#0f172a';
    } else {
        this.scene.background = null;
        this.renderer.setClearColor(0x000000, 0);
        this.container.style.background = 'radial-gradient(ellipse at center, rgba(60,60,60,0.14) 0%, rgba(90,90,90,0.05) 42%, rgba(255,255,255,0) 72%), #fbfcfe';
    }

    canvas.style.background = 'transparent';
};

ViewerApp.prototype.toggleLightPreset = function () {
    this.lightIndex = (this.lightIndex + 1) % this.lightPresets.length;
    var value = this.lightPresets[this.lightIndex];
    if (this.ambientLight) { this.ambientLight.intensity = value; }
    if (this.dirLight) { this.dirLight.intensity = value + 0.12; }
    this.requestRender(1);
};
