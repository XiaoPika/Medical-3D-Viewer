window.Med3DModelPanel = window.Med3DModelPanel || {
    render: function render(modelList, items, handlers) {
        if (!modelList) {
            return;
        }

        handlers = handlers || {};

        if (!items || !items.length) {
            modelList.innerHTML = '<li class="viewer-model-item"><span>暂无模型</span><span>--</span></li>';
            return;
        }

        modelList.innerHTML = items.map(function (item, index) {
            var name = escapeHtml(item.display_name || ('模型 ' + (index + 1)));
            var color = escapeHtml(item.color_hex || '#d9e2f2');
            var opacityTitle = escapeHtml(item.opacity_label || '透明度/显隐');

            return '' +
                '<li class="viewer-model-item">' +
                '  <span class="viewer-model-name" title="' + name + '">' + name + '</span>' +
                '  <button class="viewer-model-opacity-btn" type="button" data-model-opacity="' + item.id + '" title="' + opacityTitle + '" aria-label="' + opacityTitle + '">' +
                '    <span class="viewer-model-opacity-btn__icon">●</span>' +
                '  </button>' +
                '  <label class="viewer-model-color-label" title="调整颜色">' +
                '    <input class="viewer-model-color-input" type="color" data-model-color="' + item.id + '" value="' + color + '" aria-label="调整颜色">' +
                '  </label>' +
                '</li>';
        }).join('');

        Array.prototype.forEach.call(modelList.querySelectorAll('[data-model-opacity]'), function (button) {
            button.addEventListener('click', function () {
                if (typeof handlers.onCycleOpacity === 'function') {
                    handlers.onCycleOpacity(Number(this.getAttribute('data-model-opacity')));
                }
            });
        });

        Array.prototype.forEach.call(modelList.querySelectorAll('[data-model-color]'), function (input) {
            input.addEventListener('input', function () {
                if (typeof handlers.onColorChange === 'function') {
                    handlers.onColorChange(Number(this.getAttribute('data-model-color')), this.value);
                }
            });
        });
    }
};

function escapeHtml(value) {
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}
