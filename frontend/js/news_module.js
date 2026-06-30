document.addEventListener('DOMContentLoaded', function() {
    const newsCategoryTabs = document.getElementById('newsCategoryTabs');
    const newsSearchBar = document.getElementById('newsSearchBar');
    const loadingSpinner = document.getElementById('loadingSpinner');
    const noResultsMessage = document.getElementById('noResultsMessage');
    const newsGridContainers = document.querySelectorAll('.news-grid-container');

    let currentCategory = 'general';
    let currentSearchQuery = '';

    function timeAgo(dateString) {
        const now = new Date();
        const publishedDate = new Date(dateString);
        const seconds = Math.round((now - publishedDate) / 1000);
        const minutes = Math.round(seconds / 60);
        const hours = Math.round(minutes / 60);
        const days = Math.round(hours / 24);
        if (seconds < 60) return `${seconds} seconds ago`;
        if (minutes < 60) return `${minutes} minutes ago`;
        if (hours < 24) return `${hours} hours ago`;
        return `${days} days ago`;
    }

    async function toggleBookmark(icon, article) {
        const isBookmarked = icon.classList.contains('fas');
        const action = isBookmarked ? 'remove' : 'add';

        try {
            const response = await fetch('backend/php/bookmark-handler.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: action,
                    article_title: article.title,
                    article_url: article.url,
                    article_image_url: article.urlToImage,
                    article_description: article.description
                })
            });
            const data = await response.json();
            if (data.success) {
                updateBookmarkIcon(icon, !isBookmarked);
            } else {
                console.error('Bookmark error:', data.message);
            }
        } catch (error) {
            console.error('Failed to toggle bookmark:', error);
        }
    }

    function updateBookmarkIcon(icon, isBookmarked) {
        icon.classList.toggle('fas', isBookmarked); // solid star
        icon.classList.toggle('far', !isBookmarked); // regular star
    }

    async function checkBookmarkedStatus() {
        const articles = document.querySelectorAll('.bookmark-icon');
        const articleUrls = Array.from(articles).map(icon => icon.dataset.articleUrl);
        if (articleUrls.length === 0) return;

        try {
            const response = await fetch('backend/php/bookmark-handler.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'get_all' })
            });
            const data = await response.json();
            if (data.success && data.bookmarks) {
                const bookmarkedUrls = new Set(data.bookmarks.map(b => b.article_url));
                articles.forEach(icon => {
                    if (bookmarkedUrls.has(icon.dataset.articleUrl)) {
                        updateBookmarkIcon(icon, true);
                    }
                });
            }
        } catch (error) {
            console.error('Failed to check bookmarks:', error);
        }
    }

    function renderNewsCards(articles, targetContainer) {
        targetContainer.innerHTML = '';
        if (articles.length === 0) {
            noResultsMessage.style.display = 'block';
            return;
        }
        noResultsMessage.style.display = 'none';

        articles.forEach(article => {
            const newsCard = document.createElement('div');
            newsCard.classList.add('col');
            newsCard.innerHTML = `
                <div class="news-card-item">
                    ${article.urlToImage ? `<img src="${article.urlToImage}" class="news-card-image" alt="${article.title}">` : ''}
                    <div class="news-card-body">
                        <h5 class="card-title">${article.title}</h5>
                        <p class="card-text">${article.description || ''}</p>
                    </div>
                    <div class="news-card-footer">
                        <span class="publish-time">${timeAgo(article.publishedAt)}</span>
                        <div>
                            <a href="${article.url}" class="btn btn-read-more" target="_blank">Read Full Article</a>
                            <i class="far fa-star bookmark-icon ms-2" data-article-url="${article.url}"></i>
                        </div>
                    </div>
                </div>
            `;
            const bookmarkIcon = newsCard.querySelector('.bookmark-icon');
            bookmarkIcon.addEventListener('click', () => toggleBookmark(bookmarkIcon, article));
            targetContainer.appendChild(newsCard);
        });

        checkBookmarkedStatus();
    }

    async function fetchNews(category, searchQuery = '') {
        loadingSpinner.style.display = 'block';
        noResultsMessage.style.display = 'none';
        newsGridContainers.forEach(container => container.innerHTML = '');

        const queryParams = new URLSearchParams({ 
            ...(searchQuery ? { search_query: searchQuery } : { category }),
        });

        try {
            const response = await fetch(`backend/php/fetch_news.php?${queryParams.toString()}`);
            const data = await response.json();

            if (data.success) {
                const targetContainer = document.querySelector(searchQuery ? '.tab-pane.show.active .news-grid-container' : `#${category} .news-grid-container`);
                renderNewsCards(data.articles, targetContainer);
            } else {
                noResultsMessage.style.display = 'block';
                noResultsMessage.textContent = `Error: ${data.message}`;
            }
        } catch (error) {
            noResultsMessage.style.display = 'block';
            noResultsMessage.textContent = 'Failed to connect to the news service.';
        } finally {
            loadingSpinner.style.display = 'none';
        }
    }

    newsCategoryTabs.addEventListener('click', (event) => {
        const targetButton = event.target.closest('.nav-link');
        if (targetButton) {
            currentCategory = targetButton.dataset.category;
            currentSearchQuery = '';
            newsSearchBar.value = '';
            fetchNews(currentCategory);
        }
    });

    let searchTimeout;
    newsSearchBar.addEventListener('input', () => {
        clearTimeout(searchTimeout);
        const query = newsSearchBar.value.trim();
        searchTimeout = setTimeout(() => {
            currentSearchQuery = query;
            if (query.length > 2) {
                fetchNews(currentCategory, currentSearchQuery);
            } else if (query.length === 0) {
                fetchNews(currentCategory);
            }
        }, 500);
    });

    setInterval(() => fetchNews(currentCategory, currentSearchQuery), 10 * 60 * 1000);
    fetchNews(currentCategory);
});
