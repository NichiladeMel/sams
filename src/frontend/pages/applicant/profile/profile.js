/**
 * SAMS Applicant Profile JavaScript
 *
 * Mobile sidebar behavior is handled by assets/js/layout.js.
 */

document.addEventListener('DOMContentLoaded', () => {
    fetchProfileData();
});

async function fetchProfileData() {
    try {
        const data = await SAMS.fetchJson(
            SAMS.endpoints.profileData()
        );

        if (data.status === 'success') {
            populateUI(data.payload);
        } else {
            showAlert(
                'profileAlert',
                data.message ||
                'Error loading profile data.',
                'error'
            );
        }

    } catch (error) {
        console.error('Profile fetch error:', error);

        showAlert(
            'profileAlert',
            error.message ||
            'Failed to connect to the server.',
            'error'
        );
    }
}

function populateUI(applicant) {
    const fullName =
        applicant.full_name || 'Applicant';

    document.getElementById('ui-summary-name').textContent =
        fullName;

    document.getElementById('ui-summary-email').textContent =
        applicant.email || '-';

    document.getElementById('ui-avatar').textContent =
        fullName.charAt(0).toUpperCase();

    const active =
        Number(applicant.is_active) === 1;

    document.getElementById('ui-summary-status').textContent =
        active
            ? 'Active Account'
            : 'Inactive Account';

    document
        .getElementById('ui-status-dot')
        .classList.toggle('active', active);

    document.getElementById('ui-view-name').textContent =
        fullName;

    document.getElementById('ui-view-nic').textContent =
        applicant.nic || '-';

    document.getElementById('ui-view-phone').textContent =
        applicant.phone || '-';

    document.getElementById('ui-view-email').textContent =
        applicant.email || '-';

    document.getElementById('ui-view-address').textContent =
        applicant.address || '-';

    document.getElementById('ui-view-status').textContent =
        active ? 'Active' : 'Inactive';

    document.getElementById('ui-view-created').textContent =
        applicant.created_at || '-';

    document.getElementById('ui-view-updated').textContent =
        applicant.updated_at || '-';

    document.getElementById('inputName').value =
        fullName;

    document.getElementById('inputNic').value =
        applicant.nic || '';

    document.getElementById('inputPhone').value =
        applicant.phone || '';

    document.getElementById('inputEmail').value =
        applicant.email || '';

    document.getElementById('inputAddress').value =
        applicant.address || '';
}

function enableEditMode() {
    document.getElementById('profileView').style.display =
        'none';

    document.getElementById('profileForm').style.display =
        'block';

    document.getElementById('profileAlert').style.display =
        'none';
}

function cancelEditMode() {
    document.getElementById('profileForm').style.display =
        'none';

    document.getElementById('profileView').style.display =
        'block';

    document.getElementById('profileAlert').style.display =
        'none';

    fetchProfileData();
}

async function handleProfileUpdate(event) {
    event.preventDefault();

    const form =
        document.getElementById('profileForm');

    const saveButton =
        document.getElementById('btnSaveProfile');

    if (!form.checkValidity()) {
        form.reportValidity();

        showAlert(
            'profileAlert',
            'Please fill in all required fields correctly.',
            'error'
        );

        return;
    }

    const formData = new FormData(form);
    formData.append('action', 'update_profile');

    saveButton.disabled = true;
    saveButton.textContent = 'Saving...';

    try {
        const data = await SAMS.fetchJson(
            SAMS.endpoints.profile(),
            {
                method: 'POST',
                body: formData
            }
        );

        if (data.status === 'success') {
            document.getElementById('profileForm').style.display =
                'none';

            document.getElementById('profileView').style.display =
                'block';

            await fetchProfileData();

            showAlert(
                'profileAlert',
                data.message ||
                'Profile updated successfully.',
                'success'
            );

        } else {
            showAlert(
                'profileAlert',
                data.message ||
                'Failed to update profile.',
                'error'
            );
        }

    } catch (error) {
        console.error('Profile update error:', error);

        showAlert(
            'profileAlert',
            error.message ||
            'Server connection error.',
            'error'
        );

    } finally {
        saveButton.disabled = false;
        saveButton.textContent = 'Save Changes';
    }
}

function enablePasswordMode() {
    document.getElementById('passwordView').style.display =
        'none';

    document.getElementById('passwordForm').style.display =
        'block';

    document.getElementById('passwordAlert').style.display =
        'none';

    document.getElementById('passwordForm').reset();
}

function cancelPasswordMode() {
    document.getElementById('passwordForm').style.display =
        'none';

    document.getElementById('passwordView').style.display =
        'block';

    document.getElementById('passwordAlert').style.display =
        'none';
}

async function handlePasswordChange(event) {
    event.preventDefault();

    const form =
        document.getElementById('passwordForm');

    const newPassword =
        document.getElementById('newPassword').value;

    const confirmPassword =
        document.getElementById('confirmPassword').value;

    const saveButton =
        document.getElementById('btnSavePassword');

    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    if (newPassword !== confirmPassword) {
        showAlert(
            'passwordAlert',
            'New passwords do not match.',
            'error'
        );
        return;
    }

    const formData = new FormData(form);
    formData.append('action', 'change_password');

    saveButton.disabled = true;
    saveButton.textContent = 'Changing...';

    try {
        const data = await SAMS.fetchJson(
            SAMS.endpoints.profile(),
            {
                method: 'POST',
                body: formData
            }
        );

        if (data.status === 'success') {
            cancelPasswordMode();

            showAlert(
                'profileAlert',
                data.message ||
                'Password changed successfully.',
                'success'
            );

        } else {
            showAlert(
                'passwordAlert',
                data.message ||
                'Failed to change password.',
                'error'
            );
        }

    } catch (error) {
        console.error(
            'Password change error:',
            error
        );

        showAlert(
            'passwordAlert',
            error.message ||
            'Server connection error.',
            'error'
        );

    } finally {
        saveButton.disabled = false;
        saveButton.textContent = 'Change Password';
    }
}

function showAlert(elementId, message, type) {
    const alertBox =
        document.getElementById(elementId);

    alertBox.textContent = message;

    alertBox.className =
        'alert ' +
        (
            type === 'success'
                ? 'alert-success'
                : 'alert-error'
        );

    alertBox.style.display = 'block';
}
