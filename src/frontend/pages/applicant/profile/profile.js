/**
 * SAMS Applicant Profile JavaScript
 *
 * Uses the same direct-fetch pattern as the migrated Dashboard.
 * Authentication is handled by the existing HttpOnly JWT cookie.
 */

const PROFILE_ENDPOINT = '/sams/src/api/applicant/profile';
const PASSWORD_ENDPOINT = '/sams/src/api/applicant/change-password';

document.addEventListener('DOMContentLoaded', () => {
    document
        .getElementById('btnEditProfile')
        ?.addEventListener('click', enableEditMode);

    document
        .getElementById('btnCancelProfile')
        ?.addEventListener('click', cancelEditMode);

    document
        .getElementById('profileForm')
        ?.addEventListener('submit', handleProfileUpdate);

    document
        .getElementById('btnEnablePassword')
        ?.addEventListener('click', enablePasswordMode);

    document
        .getElementById('btnCancelPassword')
        ?.addEventListener('click', cancelPasswordMode);

    document
        .getElementById('passwordForm')
        ?.addEventListener('submit', handlePasswordChange);

    fetchProfileData();
});

async function fetchProfileData() {
    try {
        const response = await fetch(PROFILE_ENDPOINT, {
            method: 'GET',
            credentials: 'include'
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(
                data.message || 'Error loading profile data.'
            );
        }

        populateUI(data.data || {});

    } catch (error) {
        console.error('Profile fetch error:', error);

        showAlert(
            'profileAlert',
            error.message || 'Failed to connect to the server.',
            'error'
        );
    }
}

function populateUI(applicant) {
    const fullName = applicant.full_name || 'Applicant';
    const active = Number(applicant.is_active) === 1;

    document.getElementById('ui-summary-name').textContent = fullName;
    document.getElementById('ui-summary-email').textContent = applicant.email || '-';
    document.getElementById('ui-avatar').textContent = fullName.charAt(0).toUpperCase();
    document.getElementById('ui-summary-status').textContent = active
        ? 'Active Account'
        : 'Inactive Account';

    document
        .getElementById('ui-status-dot')
        .classList.toggle('active', active);

    document.getElementById('ui-view-name').textContent = fullName;
    document.getElementById('ui-view-nic').textContent = applicant.nic || '-';
    document.getElementById('ui-view-phone').textContent = applicant.phone || '-';
    document.getElementById('ui-view-email').textContent = applicant.email || '-';
    document.getElementById('ui-view-address').textContent = applicant.address || '-';
    document.getElementById('ui-view-status').textContent = active ? 'Active' : 'Inactive';
    document.getElementById('ui-view-created').textContent = applicant.created_at || '-';
    document.getElementById('ui-view-updated').textContent = applicant.updated_at || '-';

    document.getElementById('inputName').value = fullName;
    document.getElementById('inputNic').value = applicant.nic || '';
    document.getElementById('inputPhone').value = applicant.phone || '';
    document.getElementById('inputEmail').value = applicant.email || '';
    document.getElementById('inputAddress').value = applicant.address || '';
}

function enableEditMode() {
    document.getElementById('profileView').style.display = 'none';
    document.getElementById('profileForm').style.display = 'block';
    document.getElementById('profileAlert').style.display = 'none';
}

function cancelEditMode() {
    document.getElementById('profileForm').style.display = 'none';
    document.getElementById('profileView').style.display = 'block';
    document.getElementById('profileAlert').style.display = 'none';

    fetchProfileData();
}

async function handleProfileUpdate(event) {
    event.preventDefault();

    const form = document.getElementById('profileForm');
    const saveButton = document.getElementById('btnSaveProfile');

    if (!form.checkValidity()) {
        form.reportValidity();

        showAlert(
            'profileAlert',
            'Please fill in all required fields correctly.',
            'error'
        );

        return;
    }

    saveButton.disabled = true;
    saveButton.textContent = 'Saving...';

    try {
        const response = await fetch(PROFILE_ENDPOINT, {
            method: 'POST',
            credentials: 'include',
            body: new FormData(form)
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(
                data.message || 'Failed to update profile.'
            );
        }

        document.getElementById('profileForm').style.display = 'none';
        document.getElementById('profileView').style.display = 'block';

        await fetchProfileData();

        showAlert(
            'profileAlert',
            data.message || 'Profile updated successfully.',
            'success'
        );

    } catch (error) {
        console.error('Profile update error:', error);

        showAlert(
            'profileAlert',
            error.message || 'Server connection error.',
            'error'
        );

    } finally {
        saveButton.disabled = false;
        saveButton.textContent = 'Save Changes';
    }
}

function enablePasswordMode() {
    document.getElementById('passwordView').style.display = 'none';
    document.getElementById('passwordForm').style.display = 'block';
    document.getElementById('passwordAlert').style.display = 'none';
    document.getElementById('passwordForm').reset();
}

function cancelPasswordMode() {
    document.getElementById('passwordForm').style.display = 'none';
    document.getElementById('passwordView').style.display = 'block';
    document.getElementById('passwordAlert').style.display = 'none';
}

async function handlePasswordChange(event) {
    event.preventDefault();

    const form = document.getElementById('passwordForm');
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    const saveButton = document.getElementById('btnSavePassword');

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

    saveButton.disabled = true;
    saveButton.textContent = 'Changing...';

    try {
        const response = await fetch(PASSWORD_ENDPOINT, {
            method: 'POST',
            credentials: 'include',
            body: new FormData(form)
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(
                data.message || 'Failed to change password.'
            );
        }

        cancelPasswordMode();

        showAlert(
            'profileAlert',
            data.message || 'Password changed successfully.',
            'success'
        );

    } catch (error) {
        console.error('Password change error:', error);

        showAlert(
            'passwordAlert',
            error.message || 'Server connection error.',
            'error'
        );

    } finally {
        saveButton.disabled = false;
        saveButton.textContent = 'Change Password';
    }
}

function showAlert(elementId, message, type) {
    const alertBox = document.getElementById(elementId);

    if (!alertBox) {
        return;
    }

    alertBox.textContent = message;
    alertBox.className = 'alert ' + (
        type === 'success'
            ? 'alert-success'
            : 'alert-error'
    );
    alertBox.style.display = 'block';
}
