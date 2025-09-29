//add capture student image
function openCamera(buttonId) {
  navigator.mediaDevices
    .getUserMedia({ video: true })
    .then((stream) => {
      const video = document.createElement("video");
      video.srcObject = stream;
      document.body.appendChild(video);

      video.play();

      setTimeout(() => {
        const capturedImage = captureImage(video);
        stream.getTracks().forEach((track) => track.stop());
        document.body.removeChild(video);

        const imgElement = document.getElementById(
          buttonId + "-captured-image"
        );
        imgElement.src = capturedImage;
        const hiddenInput = document.getElementById(
          buttonId + "-captured-image-input"
        );
        hiddenInput.value = capturedImage;
      }, 500);
    })
    .catch((error) => {
      console.error("Error accessing webcam:", error);
    });
}

const takeMultipleImages = async () => {
  document.getElementById("open_camera").style.display = "none";

  const images = document.getElementById("multiple-images");

  for (let i = 1; i <= 5; i++) {
    // Create the image box element
    const imageBox = document.createElement("div");
    imageBox.classList.add("image-box");

    const imgElement = document.createElement("img");
    imgElement.id = `image_${i}-captured-image`;

    const editIcon = document.createElement("div");
    editIcon.classList.add("edit-icon");

    const icon = document.createElement("i");
    icon.classList.add("fas", "fa-camera");
    icon.setAttribute("onclick", `openCamera("image_"+${i})`);

    const hiddenInput = document.createElement("input");
    hiddenInput.type = "hidden";
    hiddenInput.id = `image_${i}-captured-image-input`;
    hiddenInput.name = `capturedImage${i}`;

    editIcon.appendChild(icon);
    imageBox.appendChild(imgElement);
    imageBox.appendChild(editIcon);
    imageBox.appendChild(hiddenInput);
    images.appendChild(imageBox);
    await captureImageWithDelay(i);
  }
};

const captureImageWithDelay = async (i) => {
  try {
    // Get camera stream
    const stream = await navigator.mediaDevices.getUserMedia({ video: true });
    const video = document.createElement("video");
    video.srcObject = stream;
    document.body.appendChild(video);
    video.play();

    // Wait for 500ms before capturing the image
    await new Promise((resolve) => setTimeout(resolve, 500));

    // Capture the image
    const capturedImage = captureImage(video);

    // Stop the video stream and remove the video element
    stream.getTracks().forEach((track) => track.stop());
    document.body.removeChild(video);

    // Update the image and hidden input
    const imgElement = document.getElementById(`image_${i}-captured-image`);
    imgElement.src = capturedImage;

    const hiddenInput = document.getElementById(
      `image_${i}-captured-image-input`
    );
    hiddenInput.value = capturedImage;
  } catch (err) {
    console.error("Error accessing camera: ", err);
  }
};

function captureImage(video) {
  const canvas = document.createElement("canvas");
  canvas.width = video.videoWidth;
  canvas.height = video.videoHeight;
  const context = canvas.getContext("2d");

  context.drawImage(video, 0, 0, canvas.width, canvas.height);

  return canvas.toDataURL("image/png");
}

// EDIT FUNCTIONALITY

// Function to open the edit modal and fetch data
function openEditModal(entity, id, name) {
    console.log('DEBUG: Opening edit modal for:', entity, 'ID:', id, 'Name:', name);
    
    // Show the form/modal
    document.getElementById('form').style.display = 'block';
    document.getElementById('overlay').style.display = 'block';

    // Change the form title to "Edit"
    const formTitle = document.querySelector('.form-title p');
    if (formTitle) {
        formTitle.textContent = `Edit ${entity.charAt(0).toUpperCase() + entity.slice(1)}`;
    }

    // Update validation for edit mode
    updateValidationForMode(true);

    // Change submit button for update
    const submitBtn = document.querySelector('.submit');
    if (submitBtn) {
        submitBtn.value = `Update ${entity.charAt(0).toUpperCase() + entity.slice(1)}`;
        submitBtn.name = `update${entity.charAt(0).toUpperCase() + entity.slice(1)}`;
    }

    // Fetch existing data
    const fetchUrl = '/FaceRecognitionAttendanceSystem/resources/pages/administrator/handle_fetch.php';
    
    fetch(fetchUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id: id, name: name })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            // Pre-fill the form with the fetched data
            const formData = data.data;
            for (const key in formData) {
                if (formData.hasOwnProperty(key) && key !== 'Id' && key !== 'dateRegistered' && key !== 'dateCreated' && key !== 'studentImage' && key !== 'password') {
                    const input = document.querySelector(`[name="${key}"]`);
                    if (input) {
                        input.value = formData[key];
                    }
                }
            }

            // Clear password field for editing
            document.getElementById('password').value = '';

            // Store the ID and entity type for the update
            setEditFields(id, entity);

        } else {
            alert('Failed to fetch data for editing: ' + data.error);
        }
    })
    .catch(error => {
        console.error('DEBUG: Fetch error:', error);
        alert('Error fetching data: ' + error.message);
    });
}

// Function to set edit hidden fields
function setEditFields(id, entity) {
    let idInput = document.querySelector('input[name="editId"]');
    if (!idInput) {
        idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'editId';
        document.querySelector('form').appendChild(idInput);
    }
    idInput.value = id;

    let entityInput = document.querySelector('input[name="editEntity"]');
    if (!entityInput) {
        entityInput = document.createElement('input');
        entityInput.type = 'hidden';
        entityInput.name = 'editEntity';
        document.querySelector('form').appendChild(entityInput);
    }
    entityInput.value = entity;
}

// Function to handle form submission
function handleFormSubmit(e) {
    const editId = document.querySelector('input[name="editId"]');
    const editEntity = document.querySelector('input[name="editEntity"]');
    
    if (editId && editEntity) {
        // This is an edit operation
        e.preventDefault();
        updateRecord(e, editId.value, editEntity.value);
    }
    // For add operation, let the form submit normally
}

// Function to handle the update record operation
function updateRecord(e, editId, editEntity) {
    e.preventDefault();

    const form = e.target.closest('form');
    const formData = new FormData(form);

    let dataToSend = {};
    for (let [key, value] of formData.entries()) {
        if (key !== 'editId' && key !== 'editEntity') {
            dataToSend[key] = value;
        }
    }

    // For lecture update, exclude password if empty
    if (editEntity === 'lecture' && (!dataToSend.password || dataToSend.password === '')) {
        delete dataToSend.password;
    }

    let tableName = editEntity === 'student' ? 'students' : 'lecture';

    fetch('/FaceRecognitionAttendanceSystem/resources/pages/administrator/handle_update.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            id: editId,
            name: tableName,
            data: dataToSend
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Update successful!');
            closeForm();
            updateTableRow(editId, editEntity, dataToSend);
        } else {
            alert('Error updating: ' + data.error);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred during update.');
    });
}

// Function to update table row after successful edit
function updateTableRow(id, entity, updatedData) {
    const row = document.getElementById(`row${entity}${id}`);
    
    if (row) {
        if (entity === 'lecture') {
            row.cells[0].textContent = (updatedData.firstName || '') + ' ' + (updatedData.lastName || '');
            row.cells[1].textContent = updatedData.email || '';
            row.cells[2].textContent = updatedData.phoneNumber || '';
            row.cells[3].textContent = updatedData.faculty || '';
        } else if (entity === 'student') {
            row.cells[0].textContent = updatedData.registrationNumber || '';
            row.cells[1].textContent = updatedData.firstName || '';
            row.cells[2].textContent = updatedData.faculty || '';
            row.cells[3].textContent = updatedData.course || '';
            row.cells[4].textContent = updatedData.email || '';
        }
    } else {
        location.reload();
    }
}

// Function to completely reset the form to add mode
function resetFormToAddMode() {
    const form = document.getElementById('lectureForm');
    if (!form) return;
    
    // Remove all hidden edit fields
    const editIdInput = document.querySelector('input[name="editId"]');
    const editEntityInput = document.querySelector('input[name="editEntity"]');
    if (editIdInput) editIdInput.remove();
    if (editEntityInput) editEntityInput.remove();
    
    // Reset form title
    const formTitle = document.querySelector('.form-title p');
    if (formTitle) {
        formTitle.textContent = 'Add Lecturer';
    }
    
    // Reset submit button
    const submitBtn = document.querySelector('.submit');
    if (submitBtn) {
        submitBtn.value = 'Save Lecture';
        submitBtn.name = 'addLecture';
    }
    
    // Completely clear all form fields
    form.reset();
    
    // Manually clear each input to ensure they're empty
    const textInputs = form.querySelectorAll('input[type="text"], input[type="email"], input[type="password"]');
    textInputs.forEach(input => {
        input.value = '';
    });
    
    // Reset select field
    const select = form.querySelector('select[name="faculty"]');
    if (select) {
        select.selectedIndex = 0;
    }
    
    // Update validation for add mode
    updateValidationForMode(false);
    
    // Clear error messages
    const errorMessages = document.querySelectorAll('#emailError, #phoneError, #passwordError');
    errorMessages.forEach(error => {
        error.style.display = 'none';
    });
    
    // Enable submit button
    const submitBtnElement = document.getElementById('submitBtn');
    if (submitBtnElement) {
        submitBtnElement.disabled = false;
    }
}

// Function to close form
function closeForm() {
    document.getElementById('form').style.display = 'none';
    document.getElementById('overlay').style.display = 'none';
    resetFormToAddMode(); // Always reset to add mode when closing
}

// Function to update validation rules based on mode
function updateValidationForMode(isEditMode) {
    const passwordField = document.getElementById('password');
    const passwordNote = document.getElementById('passwordNote');
    
    if (isEditMode) {
        passwordField.placeholder = "Password (leave empty to keep current)";
        passwordField.required = false;
        if (passwordNote) {
            passwordNote.style.display = 'block';
        }
    } else {
        passwordField.placeholder = "Password (min 8 characters)";
        passwordField.required = true;
        if (passwordNote) {
            passwordNote.style.display = 'none';
        }
    }
}

// Function to show form for adding
function showAddForm() {
    resetFormToAddMode(); // Completely reset the form first
    document.getElementById('form').style.display = 'block';
    document.getElementById('overlay').style.display = 'block';
}

// Event listeners when the page loads
document.addEventListener('DOMContentLoaded', function() {
    // Event delegation for edit icons
    document.body.addEventListener('click', function(e) {
        if (e.target.classList.contains('edit')) {
            const id = e.target.getAttribute('data-id');
            const name = e.target.getAttribute('data-name');
            const entity = e.target.getAttribute('data-entity');
            openEditModal(entity, id, name);
        }
        
        // Close form when close button is clicked
        if (e.target.classList.contains('close')) {
            closeForm();
        }
        
        // Show add form when add button is clicked
        if (e.target.classList.contains('add') || e.target.closest('.add')) {
            showAddForm();
        }
    });

    // Add event listener to form submit button
    const submitBtn = document.querySelector('.submit');
    if (submitBtn) {
        submitBtn.addEventListener('click', handleFormSubmit);
    }
    
    // Direct event listener to the Add button
    const addButton = document.querySelector('.add');
    if (addButton) {
        addButton.addEventListener('click', showAddForm);
    }
});