// frontend/js/parent_settings.js

document.addEventListener('DOMContentLoaded', () => {

    const updateEmailForm = document.getElementById('updateEmailForm');
    const emailMessageDiv = document.getElementById('emailMessage');

    const updatePasswordForm = document.getElementById('updatePasswordForm');
    const passwordMessageDiv = document.getElementById('passwordMessage');

    const deleteAccountForm = document.getElementById('deleteAccountForm');
    const deleteMessageDiv = document.getElementById('deleteMessage');

    // Generic function to handle form submissions
    const handleSubmit = async (event, form, messageDiv, redirectUrl = null) => {
        event.preventDefault();
        messageDiv.innerHTML = ''; // Clear previous messages

        const formData = new FormData(form);
        formData.append('action', form.id.replace('Form', '')); // Derive action from form ID

        try {
            const response = await fetch('backend/php/parent-settings-handler.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (result.success) {
                messageDiv.innerHTML = `<div class="alert alert-success">${result.message}</div>`;
                if (redirectUrl) {
                    setTimeout(() => {
                        window.location.href = result.redirect || redirectUrl;
                    }, 1500); // Redirect after a short delay
                }
                // For password update, clear fields for security
                if (form.id === 'updatePasswordForm') {
                    form.reset();
                }
            } else {
                messageDiv.innerHTML = `<div class="alert alert-danger">${result.message}</div>`;
            }
        } catch (error) {
            console.error('Network error:', error);
            messageDiv.innerHTML = `<div class="alert alert-danger">Network error. Please try again.</div>`;
        }
    };

    // Event listeners for each form
    if (updateEmailForm) {
        updateEmailForm.addEventListener('submit', (event) => {
            handleSubmit(event, updateEmailForm, emailMessageDiv);
        });
    }

    if (updatePasswordForm) {
        updatePasswordForm.addEventListener('submit', (event) => {
            handleSubmit(event, updatePasswordForm, passwordMessageDiv);
        });
    }

    if (deleteAccountForm) {
        deleteAccountForm.addEventListener('submit', (event) => {
            handleSubmit(event, deleteAccountForm, deleteMessageDiv, 'index.php'); // Redirect to homepage after delete
        });
    }
});
