window.Med3DControls = window.Med3DControls || {
    bindConsole: function bindConsole(viewer) {
        if (!viewer) { return false; }

        bindByAction('reset-view', function () { viewer.resetView(); });
        bindByAction('toggle-background', function () { viewer.toggleBackground(); });
        bindByAction('toggle-light', function () { viewer.toggleLightPreset(); });
        bindByAction('toggle-note-modal', function () {
            if (typeof viewer.toggleNoteModal === 'function') {
                viewer.toggleNoteModal();
            }
        });
        bindByAction('close-note-modal', function () {
            if (typeof viewer.closeNoteModal === 'function') {
                viewer.closeNoteModal();
            }
        });

        bindByAction('toggle-model-list', function () {
            var sidebar = document.getElementById('viewer-sidebar');
            if (sidebar) {
                sidebar.classList.toggle('viewer-sidebar--hidden');
            }
        });

        return true;
    }
};

function bindByAction(action, handler) {
    var element = document.querySelector('[data-action="' + action + '"]');
    if (element) { element.addEventListener('click', handler); }
}
