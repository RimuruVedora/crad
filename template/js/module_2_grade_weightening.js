document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('weightingModal');
    const createDraftBtn = document.getElementById('create-draft-btn');
    const closeModalBtns = document.querySelectorAll('.close-modal');
    const gradeItemsForm = document.getElementById('grade-items-form');
    const addItemBtn = document.getElementById('addItemBtn');
    const totalPercentageSpan = document.getElementById('total-percentage');
    const programSelect = document.querySelectorAll('select')[0]; // First select element
    const courseSelect = document.querySelectorAll('select')[1]; // Second select element
    const savePublishBtn = document.querySelector('.btn-green-save');

    let allData = {};
    let currentDraft = [];
    let selectedProgramId = null;
    let selectedSubjectId = null;
    let publishedWeightings = [];
    let currentEditingWeighting = null;

    // API Base URL
    const API_BASE = 'php/module_2_grade_weightening_backend.php';

    // Initialize the page
    async function initializePage() {
        try {
            showLoading();
            await loadAllData();
            populatePrograms();
            await loadPublishedWeightings();
            hideLoading();
        } catch (error) {
            console.error('Error initializing page:', error);
            // Don't show error to user, just use fallback data
            hideLoading();
        }
    }

    // Load all data from backend
    async function loadAllData() {
        try {
            const response = await fetch(API_BASE);
            const result = await response.json();
            
            if (result.success) {
                allData = result.data;
            } else {
                throw new Error(result.error || 'Failed to load data');
            }
        } catch (error) {
            console.error('API Error:', error);
            // Initialize with empty data structure if API fails
            allData = {
                programs: [],
                subjects: [],
                grade_components: [],
                published_weightings: []
            };
            // Show error message to user
            showError('Failed to load data from server. Please check your connection and try again.');
        }
    }

    // Populate programs dropdown
    function populatePrograms() {
        if (!programSelect) return;
        
        // Validate that programs is an array before using map
        const programsArray = Array.isArray(allData.programs) ? allData.programs : [];
        const programOptions = programsArray.map(program => 
            `<option value="${program.id}">${program.program_name || 'Unknown Program'}</option>`
        ).join('');
        
        programSelect.innerHTML = `
            <option selected>Choose a Program</option>
            ${programOptions}
        `;
    }

    // Populate courses/subjects dropdown
    function populateSubjects(programId) {
        if (!courseSelect) return;
        
        // Validate that subjects is an array before using filter and map
        const subjectsArray = Array.isArray(allData.subjects) ? allData.subjects : [];
        const filteredSubjects = subjectsArray.filter(subject => 
            subject.program_id == programId
        );
        
        const subjectOptions = filteredSubjects.map(subject => 
            `<option value="${subject.id}">${subject.subject_code || 'N/A'} - ${subject.subject_name || 'Unknown Subject'}</option>`
        ).join('');
        
        courseSelect.innerHTML = `
            <option selected>Choose a Course</option>
            ${subjectOptions}
        `;
    }

    // Create draft weighting
    async function createDraft() {
        if (!selectedProgramId || selectedProgramId === 'Choose a Program') {
            showError('Please select a program first');
            return;
        }
        
        if (!selectedSubjectId || selectedSubjectId === 'Choose a Course') {
            showError('Please select a subject/course first');
            return;
        }

        try {
            showLoading();
            
            const response = await fetch(`${API_BASE}?action=create_draft`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    program_id: selectedProgramId,
                    subject_id: selectedSubjectId,
                    created_by: 'admin'
                })
            });

            const result = await response.json();
            
            if (result.success) {
                await loadWeightingDraft();
                populateGradeItems();
                showModal();
                showSuccess('Draft created successfully');
            } else {
                showError(result.error || 'Failed to create draft');
            }
            
            hideLoading();
        } catch (error) {
            console.error('Error creating draft:', error);
            showError('Failed to create draft');
            hideLoading();
        }
    }

    // Load weighting draft
    async function loadWeightingDraft() {
        try {
            const response = await fetch(`${API_BASE}?action=weighting_draft&program_id=${selectedProgramId}&subject_id=${selectedSubjectId}`);
            const result = await response.json();
            
            if (result.success) {
                currentDraft = result.data;
                return result.total_percentage;
            } else {
                throw new Error(result.error || 'Failed to load draft');
            }
        } catch (error) {
            console.error('Error loading draft:', error);
            return 0;
        }
    }

    // Populate grade items in modal
    function populateGradeItems() {
        gradeItemsForm.innerHTML = '';
        
        currentDraft.forEach(item => {
            const gradeItem = document.createElement('div');
            gradeItem.className = 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-4';
            gradeItem.innerHTML = `
                <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md" value="${item.component_name}" readonly>
                <input type="number" class="w-full px-3 py-2 border border-gray-300 rounded-md percentage-input" value="${item.weight_percentage}" data-component-id="${item.component_id}">
                <button type="button" class="text-gray-500 text-2xl remove-item" data-weighting-id="${item.id}"><i class="fas fa-trash-alt"></i></button>
            `;
            gradeItemsForm.appendChild(gradeItem);
        });
        
        calculateTotal();
    }

    // Calculate total percentage
    function calculateTotal() {
        const percentageInputs = gradeItemsForm.querySelectorAll('.percentage-input');
        let total = 0;
        percentageInputs.forEach(input => {
            total += parseFloat(input.value) || 0;
        });
        totalPercentageSpan.textContent = total.toFixed(1);
        
        // Update visual indicator
        if (Math.abs(total - 100) < 0.1) {
            totalPercentageSpan.className = 'text-green-600 font-bold';
        } else {
            totalPercentageSpan.className = 'text-red-600 font-bold';
        }
    }

    // Add new grade item
    async function addGradeItem() {
        // Validate that a subject is selected
        if (!selectedSubjectId || selectedSubjectId === 'Choose a Course') {
            showError('Please select a subject first before adding grade components.');
            return;
        }

        const componentName = await showInputModal('Add Grade Component', 'Enter component name (e.g., "Recitation", "Laboratory"):');
        if (!componentName) return;

        try {
            // First, add the component to the database (subject-specific)
            const addComponentResponse = await fetch(`${API_BASE}?action=add_component`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    component_name: componentName,
                    description: `Custom component: ${componentName}`,
                    subject_id: selectedSubjectId
                })
            });

            const componentResult = await addComponentResponse.json();
            
            if (componentResult.success) {
                // Add to current draft
                const newItem = document.createElement('div');
                newItem.className = 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-4';
                newItem.innerHTML = `
                    <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md" value="${componentName}" readonly>
                    <input type="number" class="w-full px-3 py-2 border border-gray-300 rounded-md percentage-input" value="0" data-component-id="${componentResult.component_id}">
                    <button type="button" class="text-gray-500 text-2xl remove-item"><i class="fas fa-trash-alt"></i></button>
                `;
                gradeItemsForm.appendChild(newItem);
                calculateTotal();
                showSuccess('Component added successfully');
            } else {
                showError(componentResult.error || 'Failed to add component');
            }
        } catch (error) {
            console.error('Error adding component:', error);
            showError('Failed to add component');
        }
    }

    // Save and publish weighting
    async function saveAndPublish() {
        const percentageInputs = gradeItemsForm.querySelectorAll('.percentage-input');
        const total = Array.from(percentageInputs).reduce((sum, input) => sum + (parseFloat(input.value) || 0), 0);
        
        if (Math.abs(total - 100) > 0.1) {
            showError('Total percentage must equal 100%');
            return;
        }

        try {
            showLoading();
            
            // Prepare weightings data
            const weightings = Array.from(percentageInputs).map(input => ({
                component_id: input.dataset.componentId,
                percentage: parseFloat(input.value) || 0
            }));

            // Save draft first
            const saveResponse = await fetch(`${API_BASE}?action=save_weighting`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    program_id: selectedProgramId,
                    subject_id: selectedSubjectId,
                    weightings: weightings,
                    created_by: 'admin'
                })
            });

            const saveResult = await saveResponse.json();
            
            if (saveResult.success) {
                // Publish the weighting
                const publishResponse = await fetch(`${API_BASE}?action=publish_weighting`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        program_id: selectedProgramId,
                        subject_id: selectedSubjectId
                    })
                });

                const publishResult = await publishResponse.json();
                
                if (publishResult.success) {
                    showSuccess('Grade weighting saved and published successfully');
                    hideModal();
                    await loadAllData(); // Refresh data
                    await loadPublishedWeightings(); // Refresh weightings list
                } else {
                    showError(publishResult.error || 'Failed to publish weighting');
                }
            } else {
                showError(saveResult.error || 'Failed to save weighting');
            }
            
            hideLoading();
        } catch (error) {
            console.error('Error saving and publishing:', error);
            showError('Failed to save and publish weighting');
            hideLoading();
        }
    }

    // Utility functions
    function showModal() {
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function hideModal() {
        if (modal) {
            modal.classList.remove('flex');
            modal.classList.add('hidden');
        }
    }

    function showLoading() {
        console.log('Loading...');
    }

    function hideLoading() {
        console.log('Loading complete');
    }

    function showError(message) {
        showNotificationModal('Error', message, 'error');
    }

    function showSuccess(message) {
        showNotificationModal('Success', message, 'success');
    }

    function showNotificationModal(title, message, type) {
        // Remove existing notification modal if any
        const existingModal = document.getElementById('notificationModal');
        if (existingModal) {
            existingModal.remove();
        }

        // Create notification modal
        const modal = document.createElement('div');
        modal.id = 'notificationModal';
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50';
        
        const iconClass = type === 'error' ? 'fas fa-exclamation-circle text-red-500' : 'fas fa-check-circle text-green-500';
        const borderClass = type === 'error' ? 'border-red-500' : 'border-green-500';
        
        modal.innerHTML = `
            <div class="bg-white p-6 rounded-xl shadow-2xl w-full max-w-md border-t-4 ${borderClass}">
                <div class="flex items-center mb-4">
                    <i class="${iconClass} text-2xl mr-3"></i>
                    <h5 class="text-lg font-bold text-gray-700">${title}</h5>
                </div>
                <p class="text-gray-600 mb-6">${message}</p>
                <div class="flex justify-end">
                    <button type="button" class="bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 px-4 rounded-md transition-colors duration-200" onclick="this.closest('#notificationModal').remove()">
                        OK
                    </button>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        // Auto-remove after 5 seconds for success messages
        if (type === 'success') {
            setTimeout(() => {
                if (modal && modal.parentNode) {
                    modal.remove();
                }
            }, 5000);
        }
    }

    function showInputModal(title, placeholder) {
        return new Promise((resolve) => {
            // Remove existing input modal if any
            const existingModal = document.getElementById('inputModal');
            if (existingModal) {
                existingModal.remove();
            }

            // Create input modal
            const modal = document.createElement('div');
            modal.id = 'inputModal';
            modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50';
            
            modal.innerHTML = `
                <div class="bg-white p-6 rounded-xl shadow-2xl w-full max-w-md">
                    <div class="flex justify-between items-center mb-4">
                        <h5 class="text-lg font-bold text-gray-700">${title}</h5>
                        <button type="button" class="text-gray-500 text-2xl" onclick="this.closest('#inputModal').remove(); resolve(null);">&times;</button>
                    </div>
                    <div class="mb-6">
                        <input type="text" id="modalInput" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500" placeholder="${placeholder}" autofocus>
                    </div>
                    <div class="flex justify-end space-x-3">
                        <button type="button" class="bg-gray-500 hover:bg-gray-600 text-white font-semibold py-2 px-4 rounded-md transition-colors duration-200" onclick="this.closest('#inputModal').remove(); resolve(null);">
                            Cancel
                        </button>
                        <button type="button" id="confirmBtn" class="bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 px-4 rounded-md transition-colors duration-200">
                            Add
                        </button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            
            const input = modal.querySelector('#modalInput');
            const confirmBtn = modal.querySelector('#confirmBtn');
            
            const handleConfirm = () => {
                const value = input.value.trim();
                modal.remove();
                resolve(value || null);
            };
            
            confirmBtn.addEventListener('click', handleConfirm);
            input.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    handleConfirm();
                }
            });
            
            // Focus the input
            setTimeout(() => input.focus(), 100);
        });
    }

    // Load published weightings
    async function loadPublishedWeightings() {
        try {
            const response = await fetch(`${API_BASE}?action=published_weightings`);
            const result = await response.json();
            
            if (result.success) {
                publishedWeightings = result.data;
                displayPublishedWeightings();
            } else {
                throw new Error(result.error || 'Failed to load published weightings');
            }
        } catch (error) {
            console.error('Error loading published weightings:', error);
            const container = document.getElementById('weightings-container');
            container.innerHTML = `
                <div class="text-center py-8 text-red-500">
                    <i class="fas fa-exclamation-triangle text-2xl mb-2"></i>
                    <p>Failed to load weightings. Please try refreshing the page.</p>
                </div>
            `;
        }
    }

    // Display published weightings
    function displayPublishedWeightings() {
        const container = document.getElementById('weightings-container');
        
        if (publishedWeightings.length === 0) {
            container.innerHTML = `
                <div class="text-center py-8 text-gray-500">
                    <i class="fas fa-inbox text-3xl mb-3"></i>
                    <p class="text-lg">No published grade weightings found</p>
                    <p class="text-sm">Create and publish some grade weightings to see them here.</p>
                </div>
            `;
            return;
        }

        let html = '';
        publishedWeightings.forEach(weighting => {
            const totalPercentage = weighting.components.reduce((sum, comp) => sum + parseFloat(comp.weight_percentage), 0);
            const lastUpdated = new Date(weighting.updated_at).toLocaleDateString();
            
            html += `
                <div class="border border-gray-200 rounded-lg p-6 hover:shadow-md transition-shadow">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <h6 class="text-lg font-semibold text-gray-800">
                                ${weighting.subject_code} - ${weighting.subject_name}
                            </h6>
                            <p class="text-sm text-gray-600">Program: ${weighting.program_name}</p>
                            <p class="text-xs text-gray-500">Last updated: ${lastUpdated}</p>
                        </div>
                        <div class="flex space-x-2">
                            <button onclick="editWeighting('${weighting.program_id}', '${weighting.subject_id}')" 
                                    class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded text-sm transition-colors">
                                <i class="fas fa-edit mr-1"></i>Edit
                            </button>
                            <button onclick="deleteWeighting('${weighting.program_id}', '${weighting.subject_id}', '${weighting.subject_code} - ${weighting.subject_name}')" 
                                    class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-sm transition-colors">
                                <i class="fas fa-trash mr-1"></i>Delete
                            </button>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        ${weighting.components.map(comp => `
                            <div class="bg-gray-50 p-3 rounded border">
                                <div class="font-medium text-sm text-gray-700">${comp.component_name}</div>
                                <div class="text-lg font-bold text-blue-600">${comp.weight_percentage}%</div>
                            </div>
                        `).join('')}
                    </div>
                    
                    <div class="mt-4 flex justify-between items-center">
                        <div class="text-sm text-gray-600">
                            ${weighting.components.length} components
                        </div>
                        <div class="font-semibold ${totalPercentage === 100 ? 'text-green-600' : 'text-red-600'}">
                            Total: ${totalPercentage}%
                        </div>
                    </div>
                </div>
            `;
        });
        
        container.innerHTML = html;
    }

    // Edit weighting function
    async function editWeighting(programId, subjectId) {
        try {
            // Find the weighting data
            const weighting = publishedWeightings.find(w => 
                w.program_id == programId && w.subject_id == subjectId
            );
            
            if (!weighting) {
                showError('Weighting data not found');
                return;
            }

            currentEditingWeighting = weighting;
            
            // Populate edit modal
            document.getElementById('edit-subject-info').textContent = 
                `${weighting.subject_code} - ${weighting.subject_name} (${weighting.program_name})`;
            
            const editForm = document.getElementById('edit-grade-items-form');
            editForm.innerHTML = '';
            
            weighting.components.forEach(comp => {
                const gradeItem = document.createElement('div');
                gradeItem.className = 'grid grid-cols-1 md:grid-cols-2 gap-4 mb-4';
                gradeItem.innerHTML = `
                    <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50" 
                           value="${comp.component_name}" readonly>
                    <input type="number" class="w-full px-3 py-2 border border-gray-300 rounded-md edit-percentage-input" 
                           value="${comp.weight_percentage}" data-weighting-id="${comp.id}" min="0" max="100" step="0.1">
                `;
                editForm.appendChild(gradeItem);
            });
            
            calculateEditTotal();
            showEditModal();
            
        } catch (error) {
            console.error('Error editing weighting:', error);
            showError('Failed to load weighting for editing');
        }
    }

    // Delete weighting function
    function deleteWeighting(programId, subjectId, subjectInfo) {
        // Populate delete modal
        document.getElementById('delete-subject-info').textContent = subjectInfo;
        
        // Store the IDs for deletion
        const confirmBtn = document.getElementById('confirm-delete-btn');
        confirmBtn.onclick = () => confirmDeleteWeighting(programId, subjectId);
        
        showDeleteModal();
    }

    // Confirm delete weighting
    async function confirmDeleteWeighting(programId, subjectId) {
        try {
            showLoading();
            
            const response = await fetch(`${API_BASE}?action=delete_weighting_set&program_id=${programId}&subject_id=${subjectId}`, {
                method: 'DELETE'
            });
            
            const result = await response.json();
            
            if (result.success) {
                showSuccess('Grade weighting configuration deleted successfully');
                hideDeleteModal();
                await loadPublishedWeightings(); // Refresh the list
            } else {
                showError(result.error || 'Failed to delete weighting');
            }
            
            hideLoading();
        } catch (error) {
            console.error('Error deleting weighting:', error);
            showError('Failed to delete weighting');
            hideLoading();
        }
    }

    // Save edited weighting
    async function saveEditedWeighting() {
        const percentageInputs = document.querySelectorAll('.edit-percentage-input');
        const total = Array.from(percentageInputs).reduce((sum, input) => sum + (parseFloat(input.value) || 0), 0);
        
        if (Math.abs(total - 100) > 0.1) {
            showError('Total percentage must equal 100%');
            return;
        }

        try {
            showLoading();
            
            // Prepare weightings data
            const weightings = Array.from(percentageInputs).map(input => ({
                id: input.dataset.weightingId,
                percentage: parseFloat(input.value) || 0
            }));

            // Update each weighting
            for (const weighting of weightings) {
                const response = await fetch(`${API_BASE}?action=update_weighting`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        id: weighting.id,
                        weight_percentage: weighting.percentage
                    })
                });

                const result = await response.json();
                if (!result.success) {
                    throw new Error(result.error || 'Failed to update weighting');
                }
            }
            
            showSuccess('Grade weighting updated successfully');
            hideEditModal();
            await loadPublishedWeightings(); // Refresh the list
            hideLoading();
            
        } catch (error) {
            console.error('Error saving edited weighting:', error);
            showError('Failed to save changes');
            hideLoading();
        }
    }

    // Calculate total for edit modal
    function calculateEditTotal() {
        const percentageInputs = document.querySelectorAll('.edit-percentage-input');
        let total = 0;
        percentageInputs.forEach(input => {
            total += parseFloat(input.value) || 0;
        });
        
        const totalSpan = document.getElementById('edit-total-percentage');
        totalSpan.textContent = total.toFixed(1);
        
        // Update visual indicator
        if (Math.abs(total - 100) < 0.1) {
            totalSpan.className = 'text-green-600 font-bold';
        } else {
            totalSpan.className = 'text-red-600 font-bold';
        }
    }

    // Modal functions
    function showEditModal() {
        const modal = document.getElementById('editWeightingModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function hideEditModal() {
        const modal = document.getElementById('editWeightingModal');
        if (modal) {
            modal.classList.remove('flex');
            modal.classList.add('hidden');
        }
    }

    function showDeleteModal() {
        const modal = document.getElementById('deleteConfirmModal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function hideDeleteModal() {
        const modal = document.getElementById('deleteConfirmModal');
        if (modal) {
            modal.classList.remove('flex');
            modal.classList.add('hidden');
        }
    }

    // Make functions global for onclick handlers
    window.editWeighting = editWeighting;
    window.deleteWeighting = deleteWeighting;

    // Event listeners
    if (programSelect) {
        programSelect.addEventListener('change', (e) => {
            selectedProgramId = e.target.value;
            if (selectedProgramId && selectedProgramId !== 'Choose a Program') {
                populateSubjects(selectedProgramId);
            } else if (courseSelect) {
                courseSelect.innerHTML = '<option selected>Choose a Course</option>';
            }
        });
    }

    if (courseSelect) {
        courseSelect.addEventListener('change', (e) => {
            selectedSubjectId = e.target.value;
        });
    }

    // Basic modal functionality (fallback)
    if (createDraftBtn && modal) {
        createDraftBtn.addEventListener('click', () => {
            // Try the full function first, fallback to basic modal
            if (selectedProgramId && selectedSubjectId) {
                createDraft();
            } else {
                showModal(); // Basic modal show
            }
        });
    }

    if (closeModalBtns.length > 0) {
        closeModalBtns.forEach(btn => btn.addEventListener('click', hideModal));
    }

    if (addItemBtn) {
        addItemBtn.addEventListener('click', addGradeItem);
    }
    
    if (savePublishBtn) {
        savePublishBtn.addEventListener('click', saveAndPublish);
    }

    // Remove grade item
    if (gradeItemsForm) {
        gradeItemsForm.addEventListener('click', (e) => {
            if (e.target.closest('.remove-item')) {
                e.target.closest('.remove-item').parentElement.remove();
                calculateTotal();
            }
        });

        // Update total percentage on input change
        gradeItemsForm.addEventListener('input', calculateTotal);
    }

    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                hideModal();
            }
        });
    }

    // Edit modal event listeners
    const editModal = document.getElementById('editWeightingModal');
    const closeEditBtns = document.querySelectorAll('.close-edit-modal');
    const saveEditBtn = document.getElementById('save-edit-btn');
    const editForm = document.getElementById('edit-grade-items-form');

    if (closeEditBtns.length > 0) {
        closeEditBtns.forEach(btn => btn.addEventListener('click', hideEditModal));
    }

    if (saveEditBtn) {
        saveEditBtn.addEventListener('click', saveEditedWeighting);
    }

    if (editForm) {
        editForm.addEventListener('input', calculateEditTotal);
    }

    if (editModal) {
        editModal.addEventListener('click', (e) => {
            if (e.target === editModal) {
                hideEditModal();
            }
        });
    }

    // Delete modal event listeners
    const deleteModal = document.getElementById('deleteConfirmModal');
    const closeDeleteBtns = document.querySelectorAll('.close-delete-modal');

    if (closeDeleteBtns.length > 0) {
        closeDeleteBtns.forEach(btn => btn.addEventListener('click', hideDeleteModal));
    }

    if (deleteModal) {
        deleteModal.addEventListener('click', (e) => {
            if (e.target === deleteModal) {
                hideDeleteModal();
            }
        });
    }

    // Refresh weightings button
    const refreshBtn = document.getElementById('refresh-weightings-btn');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', async () => {
            await loadPublishedWeightings();
            showSuccess('Weightings refreshed successfully');
        });
    }

    // Initialize the page
    initializePage();
});