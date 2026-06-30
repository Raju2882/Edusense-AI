
document.addEventListener('DOMContentLoaded', function () {
    const editResourceModal = document.getElementById('editResourceModal');
    if (editResourceModal) {
        editResourceModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-id');
            const title = button.getAttribute('data-title');
            const description = button.getAttribute('data-description');
            const url = button.getAttribute('data-url');
            const filePath = button.getAttribute('data-file_path');
            const resourceType = button.getAttribute('data-resource_type');

            const modalTitle = editResourceModal.querySelector('.modal-title');
            const modalBodyInputId = editResourceModal.querySelector('#edit-id');
            const modalBodyInputTitle = editResourceModal.querySelector('#edit-title');
            const modalBodyInputDescription = editResourceModal.querySelector('#edit-description');
            const modalBodyInputUrl = editResourceModal.querySelector('#edit-url');
            const modalBodyInputFilePath = editResourceModal.querySelector('#edit-file_path');
            const modalBodyInputResourceType = editResourceModal.querySelector('#edit-resource_type');

            modalTitle.textContent = 'Edit Resource: ' + title;
            modalBodyInputId.value = id;
            modalBodyInputTitle.value = title;
            modalBodyInputDescription.value = description;
            modalBodyInputUrl.value = url;
            modalBodyInputFilePath.value = filePath;
            modalBodyInputResourceType.value = resourceType;
        });
    }
});
