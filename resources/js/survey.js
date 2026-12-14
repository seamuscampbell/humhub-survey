(function () {
    var OPTION_TYPES = [
        'multiple_choice',
        'checkboxes',
        'dropdown'
    ];

    var OTHER_TYPES = [
        'multiple_choice',
        'checkboxes'
    ];

    var GRID_TYPES = [
        'multiple_choice_grid',
        'checkbox_grid'
    ];

    function bindTypeToggle(block) {
        if (!block || block.dataset.surveyTypeBound === '1') {
            return;
        }

        var select = block.querySelector('select[name$="[type]"]');
        var optionsBox = block.querySelector('.survey-question-options');
        var otherBox = block.querySelector('.survey-question-other-config');
        var gridBox = block.querySelector('.survey-question-grid-config');
        var linearBox = block.querySelector('.survey-question-linear-config');

        if (!select) {
            return;
        }

        function sync() {
            var type = select.value;

            if (optionsBox) {
                optionsBox.style.display = OPTION_TYPES.indexOf(type) !== -1 ? '' : 'none';
            }

            if (otherBox) {
                otherBox.style.display = OTHER_TYPES.indexOf(type) !== -1 ? '' : 'none';
            }

            if (gridBox) {
                gridBox.style.display = GRID_TYPES.indexOf(type) !== -1 ? '' : 'none';
            }

            if (linearBox) {
                linearBox.style.display = type === 'linear_grid' ? '' : 'none';
            }
        }

        block.dataset.surveyTypeBound = '1';
        select.addEventListener('change', sync);
        sync();
    }

    function init() {
        var container = document.getElementById('survey-questions');
        var addButton = document.getElementById('survey-add-question');
        var template = document.getElementById('survey-question-template');

        if (!container || !addButton || !template) {
            return;
        }

        var counter = container.querySelectorAll('.survey-question').length;

        Array.prototype.forEach.call(
            container.querySelectorAll('.survey-question'),
            bindTypeToggle
        );

        if (addButton.dataset.surveyAddBound !== '1') {
            addButton.dataset.surveyAddBound = '1';
            addButton.addEventListener('click', function () {
                var html = template.innerHTML.replace(/__index__/g, String(counter));
                counter += 1;

                var wrapper = document.createElement('div');
                wrapper.innerHTML = html.trim();

                var block = wrapper.firstElementChild;

                if (!block) {
                    return;
                }

                container.appendChild(block);
                bindTypeToggle(block);

                var input = block.querySelector('input[name$="[question]"]');

                if (input) {
                    input.focus();
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    if (window.jQuery) {
        window.jQuery(document).on('pjax:end', init);
    }
})();
