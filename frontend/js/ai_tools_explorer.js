document.addEventListener('DOMContentLoaded', function() {
    const toolCardsGrid = document.getElementById('toolCardsGrid');
    const categoryItems = document.querySelectorAll('.category-item');
    const toolSearchInput = document.getElementById('toolSearchInput');
    const noResultsMessage = document.getElementById('noResultsMessage');

    let allTools = [];
    let toolsData = {}; // Will store tools grouped by category
    let activeCategory = 'all'; // Default active category

    // Function to fetch data from JSON
    async function fetchToolsData() {
        try {
            const response = await fetch('backend/ai_tools.json');
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const data = await response.json();
            allTools = data; // Store all tools
            
            // Group tools by category
            toolsData = allTools.reduce((acc, tool) => {
                if (!acc[tool.category]) {
                    acc[tool.category] = [];
                }
                acc[tool.category].push(tool);
                return acc;
            }, {});
            toolsData.all = allTools; // Add 'all' category
            
            loadCategory(activeCategory); // Initial render
        } catch (error) {
            console.error('Error fetching AI tools data:', error);
            toolCardsGrid.innerHTML = '<p class="error-message">Failed to load AI tools. Please try again later.</p>';
        }
    }

    function renderToolCards(toolsToRender) {
        toolCardsGrid.innerHTML = ''; // Clear existing cards
        if (toolsToRender.length === 0) {
            noResultsMessage.style.display = 'block';
            return;
        } else {
            noResultsMessage.style.display = 'none';
        }

        toolsToRender.forEach((tool) => {
            const card = document.createElement('div');
            card.classList.add('tool-card', 'fade-in');
            card.setAttribute('data-category', tool.category);

            // Use tool.logo if available, otherwise a placeholder or default icon
            const toolImage = tool.logo ? `<img src="${tool.logo}" alt="${tool.name} logo" class="card-logo">` : `<i class="fas fa-robot card-icon"></i>`;

            card.innerHTML = `
                <button class="bookmark-btn"><i class="far fa-bookmark"></i></button>
                ${toolImage}
                <h3 class="card-title">${tool.name}</h3>
                <p class="card-description">${tool.desc}</p>
                <a href="${tool.url}" class="try-now-btn" target="_blank">Try Now</a>
            `;
            toolCardsGrid.appendChild(card);
        });
    }

    function loadCategory(category) {
        // Highlight active category in sidebar
        categoryItems.forEach(item => item.classList.remove('active'));
        const selectedCategoryElement = document.querySelector(`.category-item[data-category="${category}"]`);
        if (selectedCategoryElement) {
            selectedCategoryElement.classList.add('active');
        }

        const currentTools = toolsData[category] || []; // Get tools for the selected category, default to empty array
        
        // Only fade out if there are existing cards
        if (toolCardsGrid.children.length > 0 && activeCategory !== category) {
            // Apply fade-out to existing cards
            Array.from(toolCardsGrid.children).forEach(card => {
                card.classList.remove('fade-in');
                card.classList.add('fade-out');
            });

            // Wait for fade-out animation to complete before rendering new cards
            setTimeout(() => {
                activeCategory = category;
                const filteredToolsBySearch = filterToolsBySearch(currentTools, toolSearchInput.value.toLowerCase());
                renderToolCards(filteredToolsBySearch);
                // No need to clear search bar on category change if we want to preserve search
            }, 300); // Match this duration with your CSS fade-out animation duration
        } else {
            activeCategory = category;
            const filteredToolsBySearch = filterToolsBySearch(currentTools, toolSearchInput.value.toLowerCase());
            renderToolCards(filteredToolsBySearch);
        }
    }

    function filterToolsBySearch(tools, searchTerm) {
        if (!searchTerm) {
            return tools;
        }
        return tools.filter(tool =>
            tool.name.toLowerCase().includes(searchTerm) ||
            tool.desc.toLowerCase().includes(searchTerm) ||
            tool.category.toLowerCase().includes(searchTerm)
        );
    }

    // Event listeners for category clicks
    categoryItems.forEach(item => {
        item.addEventListener('click', function() {
            const category = this.dataset.category;
            loadCategory(category);
        });
    });

    // Search functionality
    toolSearchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const currentTools = toolsData[activeCategory] || [];
        const filteredTools = filterToolsBySearch(currentTools, searchTerm);
        renderToolCards(filteredTools);
    });

    // Bookmark functionality (delegation)
    toolCardsGrid.addEventListener('click', function(event) {
        if (event.target.closest('.bookmark-btn')) {
            const bookmarkButton = event.target.closest('.bookmark-btn');
            bookmarkButton.classList.toggle('bookmarked');
            const bookmarkIcon = bookmarkButton.querySelector('i');
            if (bookmarkButton.classList.contains('bookmarked')) {
                bookmarkIcon.classList.remove('far');
                bookmarkIcon.classList.add('fas');
                // Optionally, save to local storage or backend
            } else {
                bookmarkIcon.classList.remove('fas');
                bookmarkIcon.classList.add('far');
                // Optionally, remove from local storage or backend
            }
        }
    });

    // Initial fetch and render
    fetchToolsData();
});