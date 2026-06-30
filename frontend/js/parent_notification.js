// frontend/js/parent_notification.js

document.addEventListener('DOMContentLoaded', () => {
    const notificationListDiv = document.getElementById('notificationList');
    const notificationFilter = document.getElementById('notificationFilter');
    const markSelectedReadBtn = document.getElementById('markSelectedReadBtn');
    const deleteSelectedBtn = document.getElementById('deleteSelectedBtn');

    // Function to fetch and render notifications
    const fetchNotifications = async (statusFilter = 'unread') => {
        notificationListDiv.innerHTML = '<p class="text-center text-muted">Loading notifications...</p>'; // Show loading
        try {
            const response = await fetch(`backend/php/notification-handler.php?status=${statusFilter}`);
            const result = await response.json();

            if (result.success) {
                renderNotifications(result.data);
            } else {
                notificationListDiv.innerHTML = `<p class="text-center text-danger">Error: ${result.message}</p>`;
            }
        } catch (error) {
            console.error('Error fetching notifications:', error);
            notificationListDiv.innerHTML = `<p class="text-center text-danger">Network error. Please try again later.</p>`;
        }
    };

    // Function to render notifications into the DOM
    const renderNotifications = (notifications) => {
        notificationListDiv.innerHTML = ''; // Clear previous notifications

        if (notifications.length === 0) {
            notificationListDiv.innerHTML = '<p class="no-notifications">No notifications found.</p>';
            return;
        }

        notifications.forEach(notification => {
            const notificationItem = document.createElement('div');
            notificationItem.classList.add('notification-item');
            if (notification.status === 'unread') {
                notificationItem.classList.add('unread');
            }
            
            // Determine icon based on notification type
            let iconClass = 'fas fa-info-circle'; // Default icon
            switch (notification.type) {
                case 'missed_study':
                case 'streak_break':
                case 'low_focus':
                    iconClass = 'fas fa-exclamation-triangle';
                    break;
                case 'mood_alert':
                    iconClass = 'fas fa-face-frown'; // More specific mood icon
                    break;
                case 'weekly_summary':
                    iconClass = 'fas fa-chart-line';
                    break;
                default:
                    iconClass = 'fas fa-bell';
                    break;
            }

            // Format date/time
            const notificationDateTime = new Date(notification.date_time);
            const formattedTime = notificationDateTime.toLocaleString(); // e.g., "10/14/2023, 10:30:00 AM"

            notificationItem.innerHTML = `
                <div class="icon"><i class="${iconClass}"></i></div>
                <div class="notification-content">
                    <p class="message">${notification.message}</p>
                    <p class="time text-muted">Student: ${notification.student_name} | ${formattedTime}</p>
                </div>
                <div class="notification-actions">
                    <div class="form-check">
                        <input class="form-check-input notification-checkbox" type="checkbox" value="${notification.id}" id="notificationCheck${notification.id}">
                        <label class="form-check-label" for="notificationCheck${notification.id}"></label>
                    </div>
                </div>
            `;
            notificationListDiv.appendChild(notificationItem);
        });
    };

    // Helper to get selected notification IDs
    const getSelectedNotificationIds = () => {
        const checkboxes = document.querySelectorAll('.notification-checkbox:checked');
        return Array.from(checkboxes).map(cb => cb.value);
    };

    // Function to send update/delete requests
    const sendNotificationAction = async (action, ids) => {
        if (ids.length === 0) {
            alert('Please select at least one notification.');
            return;
        }

        if (!confirm(`Are you sure you want to ${action.replace('_', ' ')} these notifications?`)) {
            return;
        }

        try {
            const formData = new FormData();
            formData.append('action', action);
            ids.forEach(id => formData.append('notification_ids[]', id)); // Append each ID

            const response = await fetch('backend/php/notification-handler.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (result.success) {
                alert(result.message);
                fetchNotifications(notificationFilter.value); // Re-fetch and re-render
            } else {
                alert(`Error: ${result.message}`);
            }
        } catch (error) {
            console.error('Error sending notification action:', error);
            alert('Network error or server issue. Please try again later.');
        }
    };

    // Event Listeners
    notificationFilter.addEventListener('change', (event) => {
        fetchNotifications(event.target.value);
    });

    markSelectedReadBtn.addEventListener('click', () => {
        const selectedIds = getSelectedNotificationIds();
        sendNotificationAction('mark_read', selectedIds);
    });

    deleteSelectedBtn.addEventListener('click', () => {
        const selectedIds = getSelectedNotificationIds();
        sendNotificationAction('delete', selectedIds);
    });

    // Initial fetch when the page loads
    fetchNotifications(notificationFilter.value);
});