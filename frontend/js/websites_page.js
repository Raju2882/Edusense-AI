// Global variables to store fetched data
let allWebsites = [];
let allCategories = [];

const websiteCategoryIcons = {
    "All Categories": "https://img.icons8.com/color/48/globe--v1.png",
    "Competitive Exams": "https://img.icons8.com/color/48/exam.png",
    "Free Courses": "https://img.icons8.com/color/48/online-education.png",
    "Government Exams": "https://img.icons8.com/color/48/government.png",
    "Programming Learning": "https://img.icons8.com/color/48/programming.png",
    "Tech News": "https://img.icons8.com/color/48/news.png",
    "Interview Preparation": "https://img.icons8.com/color/48/interview.png",
    "Student Resources": "https://img.icons8.com/color/48/student-center.png",
    "Skill Development": "https://img.icons8.com/color/48/skills.png",
    "Career Guidance": "https://img.icons8.com/color/48/career-development.png",
};

let currentWebsiteCategory = null;

// Function to show loading spinner
function showLoadingSpinner() {
    const websitesDisplayArea = document.getElementById('websitesDisplayArea');
    websitesDisplayArea.innerHTML = `
        <div class="d-flex justify-content-center align-items-center" style="min-height: 200px;">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    `;
}

// Function to hide loading spinner (clears the display area)
function hideLoadingSpinner() {
    const websitesDisplayArea = document.getElementById('websitesDisplayArea');
    websitesDisplayArea.innerHTML = '';
}


function createWebsiteCard(website) {
    return `
        <div class="col">
            <div class="card h-100 shadow-sm border-0 rounded-4 website-card">
                <div class="card-body text-center p-4">
                    <img src="${website.logo || 'https://img.icons8.com/color/48/globe--v1.png'}" alt="${website.name} Logo" class="feature-icon mb-3">
                    <h5 class="card-title fw-bold">${website.name}</h5>
                    <p class="text-muted card-description">${website.description}</p>
                    <a href="${website.url}" target="_blank" class="btn btn-outline-primary rounded-pill mt-2">
                        Visit Site
                    </a>
                </div>
            </div>
        </div>
    `;
}

function renderWebsites(websitesToRender) {
    const websitesDisplayArea = document.getElementById('websitesDisplayArea');
    const noWebsiteResults = document.getElementById('noWebsiteResults');

    websitesDisplayArea.innerHTML = ''; // Clear previous content

    if (websitesToRender.length === 0) {
        noWebsiteResults.style.display = 'block';
        return;
    } else {
        noWebsiteResults.style.display = 'none';
    }

    const websitesGrid = document.createElement('div');
    websitesGrid.className = 'row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4';

    websitesToRender.forEach(website => {
        websitesGrid.innerHTML += createWebsiteCard(website);
    });
    websitesDisplayArea.appendChild(websitesGrid);
}

function filterAndRenderWebsites(query = '', category = null) {
    const lowerCaseQuery = query.toLowerCase();
    let filteredWebsites = allWebsites;

    if (category && category !== "All Categories") {
        filteredWebsites = filteredWebsites.filter(website => website.category === category);
    }

    if (query) {
        filteredWebsites = filteredWebsites.filter(website =>
            website.name.toLowerCase().includes(lowerCaseQuery) ||
            website.description.toLowerCase().includes(lowerCaseQuery) ||
            (website.category && website.category.toLowerCase().includes(lowerCaseQuery))
        );
    }
    renderWebsites(filteredWebsites);
}

function renderCategoriesSidebar() {
    const websiteCategoryList = document.getElementById('websiteCategoryList');
    websiteCategoryList.innerHTML = '';

    const categoriesToRender = ["All Categories", ...allCategories];

    categoriesToRender.forEach(category => {
        const listItem = document.createElement('li');
        listItem.className = 'list-group-item';
        listItem.innerHTML = `
            <a href="#" class="d-flex align-items-center category-link" data-category="${category}">
                ${websiteCategoryIcons[category] ? `<img src="${websiteCategoryIcons[category]}" alt="${category} Icon" class="category-icon me-2">` : '<i class="bi bi-globe me-2"></i>'}
                ${category}
            </a>
        `;
        websiteCategoryList.appendChild(listItem);
    });

    websiteCategoryList.querySelectorAll('.category-link').forEach(link => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            const selectedCategory = event.currentTarget.dataset.category;
            
            websiteCategoryList.querySelectorAll('.category-link').forEach(l => l.classList.remove('active'));
            event.currentTarget.classList.add('active');

            currentWebsiteCategory = selectedCategory;
            filterAndRenderWebsites(document.getElementById('websitesSearchInput').value, currentWebsiteCategory);
        });
    });
}

async function fetchWebsites() {
    showLoadingSpinner();
    try {
        const response = await fetch('backend/php/fetch_categorized_websites.php');
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        const data = await response.json();
        if (data.error) {
            throw new Error(data.error);
        }

        allWebsites = data.websites.map(website => ({
            id: website.id,
            name: website.name,
            logo: website.logo || websiteCategoryIcons[website.category] || websiteCategoryIcons["All Categories"], // Use existing logo if available, else category icon
            description: website.description,
            url: website.url,
            category: website.category
        }));
        allCategories = data.categories;

        renderCategoriesSidebar();
        // Trigger click on "All Categories" to initially display all websites
        const allCategoriesLink = document.querySelector('.category-link[data-category="All Categories"]');
        if (allCategoriesLink) {
            allCategoriesLink.click();
        } else {
            filterAndRenderWebsites(); // Fallback
        }

    } catch (error) {
        console.error("Error fetching websites:", error);
        const websitesDisplayArea = document.getElementById('websitesDisplayArea');
        websitesDisplayArea.innerHTML = `<div class="alert alert-danger" role="alert">
                                            Failed to load websites. Please try again later.
                                        </div>`;
        const websiteCategoryList = document.getElementById('websiteCategoryList');
        websiteCategoryList.innerHTML = `<div class="alert alert-warning" role="alert">
                                            Could not load categories.
                                        </div>`;
    } finally {
        // The display area is already updated by renderWebsites or error message, so no need to explicitly hide spinner
    }
}

document.addEventListener('DOMContentLoaded', () => {
    fetchWebsites();

    document.getElementById('websitesSearchInput').addEventListener('input', (event) => {
        filterAndRenderWebsites(event.target.value, currentWebsiteCategory);
    });
});
