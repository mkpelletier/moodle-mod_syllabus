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
 * Card/tile view functionality for mod_syllabus.
 *
 * @module      mod_syllabus/cards
 * @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Initialise the card view functionality.
 *
 * @param {number} syllabusId The syllabus instance ID.
 */
export const init = (syllabusId) => {
    const cardsContainer = document.getElementById(`syllabus-cards-${syllabusId}`);
    const detailContainer = document.getElementById(`syllabus-card-detail-${syllabusId}`);

    if (!cardsContainer || !detailContainer) {
        return;
    }

    // Populate card previews from hidden content.
    cardsContainer.querySelectorAll('.mod-syllabus-card').forEach((card) => {
        const sectionId = card.dataset.sectionid;
        const hiddenContent = document.getElementById(`card-content-${sectionId}`);
        const preview = card.querySelector('.mod-syllabus-card-preview');

        if (hiddenContent && preview) {
            const text = hiddenContent.textContent.trim();
            preview.textContent = text.length > 120 ? text.substring(0, 120) + '...' : text;
        }
    });

    // Handle card clicks.
    cardsContainer.querySelectorAll('.mod-syllabus-card').forEach((card) => {
        const handleOpen = () => {
            const sectionId = card.dataset.sectionid;
            openCard(syllabusId, sectionId, cardsContainer, detailContainer);
        };

        card.addEventListener('click', handleOpen);
        card.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                handleOpen();
            }
        });
    });

    // Handle back button.
    const backBtn = detailContainer.querySelector('.mod-syllabus-card-back');
    if (backBtn) {
        backBtn.addEventListener('click', () => {
            closeCard(cardsContainer, detailContainer);
        });
    }
};

/**
 * Open a card to show its full content.
 *
 * @param {number} syllabusId The syllabus instance ID.
 * @param {string} sectionId The section ID.
 * @param {HTMLElement} cardsContainer The cards grid container.
 * @param {HTMLElement} detailContainer The detail view container.
 */
const openCard = (syllabusId, sectionId, cardsContainer, detailContainer) => {
    const hiddenContent = document.getElementById(`card-content-${sectionId}`);
    const detailContent = detailContainer.querySelector('.mod-syllabus-card-detail-content');

    if (!hiddenContent || !detailContent) {
        return;
    }

    detailContent.innerHTML = hiddenContent.innerHTML;

    // Animate transition.
    cardsContainer.style.opacity = '0';
    cardsContainer.style.transition = 'opacity 0.3s ease';

    setTimeout(() => {
        cardsContainer.style.display = 'none';
        detailContainer.style.display = 'block';
        detailContainer.style.opacity = '0';
        detailContainer.style.transition = 'opacity 0.3s ease';

        requestAnimationFrame(() => {
            detailContainer.style.opacity = '1';
        });
    }, 300);
};

/**
 * Close the detail view and return to cards.
 *
 * @param {HTMLElement} cardsContainer The cards grid container.
 * @param {HTMLElement} detailContainer The detail view container.
 */
const closeCard = (cardsContainer, detailContainer) => {
    detailContainer.style.opacity = '0';

    setTimeout(() => {
        detailContainer.style.display = 'none';
        cardsContainer.style.display = '';
        cardsContainer.style.opacity = '0';

        requestAnimationFrame(() => {
            cardsContainer.style.opacity = '1';
        });
    }, 300);
};
