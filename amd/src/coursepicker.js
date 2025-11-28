// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * TODO describe module coursepicker
 *
 * @module     local_trainingfeedbacksystem/coursepicker
 * @copyright  2025 Adebare Showemmo
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['jquery', 'core/ajax', 'core/notification'], function($, Ajax, Notification) {

    function renderList($input, items) {
        let $list = $input.next('.lts-coursepicker-list');
        if (!$list.length) {
            $list = $('<div class="lts-coursepicker-list"></div>');
            $input.after($list);
        }
        $list.empty();
        if (!items.length) {
            $list.hide();
            return;
        }
        items.forEach(function(item) {
            const $row = $('<div class="lts-coursepicker-item" tabindex="0"></div>');
            $row.text(item.label);
            $row.data('id', item.id);
            $row.on('click keydown', function(e) {
                if (e.type === 'click' || e.key === 'Enter') {
                    selectItem($input, item);
                }
            });
            $list.append($row);
        });
        positionList($input, $list);
        $list.show();
    }

    function positionList($input, $list) {
        const off = $input.position();
        $list.css({
            position: 'absolute',
            zIndex: 1000,
            left: off.left,
            top: off.top + $input.outerHeight(),
            width: $input.outerWidth()
        });
    }

    function selectItem($input, item) {
        const hiddenIdSelector = $input.data('target'); // e.g., "#id_courseid"
        $(hiddenIdSelector).val(item.id);
        $input.val(item.label);
        $input.next('.lts-coursepicker-list').hide().empty();
    }

    function wireBlurHide($input) {
        // Hide suggestions when clicking elsewhere.
        $(document).on('click', function(e) {
            if (!$(e.target).closest($input).length && !$(e.target).closest('.lts-coursepicker-list').length) {
                $input.next('.lts-coursepicker-list').hide();
            }
        });
    }

    function init(config) {
        const searchSelector = config.searchSelector || '#id_coursesearch';
        const hiddenIdSelector = config.hiddenIdSelector || '#id_courseid';
        const $input = $(searchSelector);

        if (!$input.length) {
            return;
        }

        // Attach the hidden field selector to the input.
        $input.attr('data-target', hiddenIdSelector);

        // Placeholder from lang.
        if (config.placeholder) {
            $input.attr('placeholder', config.placeholder);
        }

        let timer = null;
        $input.on('input', function() {
            const q = $input.val().trim();
            // Reset CourseID if user edits the text.
            $(hiddenIdSelector).val('');

            clearTimeout(timer);
            if (q.length < 2) {
                renderList($input, []);
                return;
            }

            timer = setTimeout(function() {
                Ajax.call([{
                    methodname: 'local_trainingfeedbacksystem_search_courses',
                    args: { q: q, limit: 20 }
                }])[0].then(function(results) {
                    renderList($input, results || []);
                }).catch(function(err) {
                    Notification.exception(err);
                });
            }, 200);
        });

        // Reposition list on resize.
        $(window).on('resize', function() {
            const $list = $input.next('.lts-coursepicker-list');
            if ($list.is(':visible')) {
                positionList($input, $list);
            }
        });

        wireBlurHide($input);
    }

    return { init: init };
});
