// Placeholder for future JavaScript functionality for the student dashboard.
// This file can be used for interactive elements, API calls, or dynamic content updates.

document.addEventListener('DOMContentLoaded', function() {
    console.log('Student Dashboard JavaScript loaded.');

    // Sidebar functionality for student dashboard
    const sidebarLinks = document.querySelectorAll('#sidebar-wrapper .list-group-item-action');
    const dashboardSections = document.querySelectorAll('.dashboard-section');

    function showSection(sectionId) {
        dashboardSections.forEach(section => {
            section.style.display = 'none';
            section.classList.remove('active'); // Remove active class for transitions/styling
        });
        const targetSection = document.getElementById(sectionId);
        if (targetSection) {
            targetSection.style.display = 'block';
            targetSection.classList.add('active'); // Add active class for transitions/styling
        }
    }

    function activateLink(link) {
        sidebarLinks.forEach(item => item.classList.remove('active'));
        link.classList.add('active');
    }

    sidebarLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault(); // Prevent default anchor behavior
            const targetId = this.getAttribute('data-target');
            showSection(targetId);
            activateLink(this);
        });
    });

    // Activate the first sidebar link and show its section by default
    if (sidebarLinks.length > 0) {
        const firstLink = sidebarLinks[0];
        const initialTargetId = firstLink.getAttribute('data-target');
        activateLink(firstLink);
        showSection(initialTargetId);
    }

    // Existing smartAdviserBtn logic (keeping if still relevant for other pages or future use)
    const smartAdviserBtn = document.getElementById('smartAdviserBtn');
    const smartStudyAdviserSection = document.getElementById('smartStudyAdviserSection');

    if (smartAdviserBtn && smartStudyAdviserSection) {
        smartAdviserBtn.addEventListener('click', function(e) {
            e.preventDefault(); // Prevent default link behavior

            if (smartStudyAdviserSection.style.display === 'none' || smartStudyAdviserSection.style.display === '') {
                smartStudyAdviserSection.style.display = 'block';
                smartStudyAdviserSection.scrollIntoView({ behavior: 'smooth' });
            } else {
                smartStudyAdviserSection.style.display = 'none';
            }
        });
    }
});


