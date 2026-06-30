document.addEventListener('DOMContentLoaded', function() {
    const bookmarksContainer = document.getElementById('bookmarksContainer');
    const loadingSpinner = document.getElementById('loadingSpinner');
    const noBookmarksMessage = document.getElementById('noBookmarksMessage');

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

    function renderBookmarks(bookmarks) {
        bookmarksContainer.innerHTML = '';
        if (bookmarks.length === 0) {
            noBookmarksMessage.style.display = 'block';
            return;
        }
        noBookmarksMessage.style.display = 'none';

        bookmarks.forEach(article => {
            const bookmarkCard = document.createElement('div');
            bookmarkCard.classList.add('col');
            bookmarkCard.innerHTML = `
                <div class="news-card-item">
                    ${article.article_image_url ? `<img src="${article.article_image_url}" class="news-card-image" alt="${article.article_title}">` : ''}
                    <div class="news-card-body">
                        <h5 class="card-title">${article.article_title}</h5>
                        <p class="card-text">${article.article_description || ''}</p>
                    </div>
                    <div class="news-card-footer">
                        <span class="publish-time">Bookmarked on ${article.bookmarked_date}</span>
                        <a href="${article.article_url}" class="btn btn-read-more" target="_blank">Read Full Article</a>
                    </div>
                </div>
            `;
            bookmarksContainer.appendChild(bookmarkCard);
        });
    }

    async function fetchBookmarks() {
        loadingSpinner.style.display = 'block';
        try {
            const response = await fetch('backend/php/bookmark-handler.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'get_all' })
            });
            const data = await response.json();
            if (data.success) {
                renderBookmarks(data.bookmarks);
            } else {
                noBookmarksMessage.style.display = 'block';
                noBookmarksMessage.textContent = `Error: ${data.message}`;
            }
        } catch (error) {
            noBookmarksMessage.style.display = 'block';
            noBookmarksMessage.textContent = 'Failed to fetch your bookmarks.';
        } finally {
            loadingSpinner.style.display = 'none';
        }
    }

    fetchBookmarks();
});
