document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('prerequisiteModal');
    const addButtons = document.querySelectorAll('.btn-add');
    const closeModalButtons = document.querySelectorAll('.close-modal');
    const programSelect = document.querySelector('select');
    const saveAllBtn = document.querySelector('.bg-blue-600');
    
    let currentSubjectId = null;
    let allData = {};

    // API Base URL
    const API_BASE = 'php/module_1_pre_requisite_backend.php';

    // Initialize the page
    async function initializePage() {
        try {
            showLoading();
            await loadAllData();
            populatePrograms();
            populateSubjectsTable();
            hideLoading();
        } catch (error) {
            console.error('Error initializing page:', error);
            showError('Failed to load data');
        }
    }

    // Load all data from backend
    async function loadAllData() {
        try {
            console.log('Loading data from API:', API_BASE);
            const response = await fetch(API_BASE);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const result = await response.json();
            console.log('API Response:', result);
            
            if (result.success) {
                allData = result.data;
                console.log('Data loaded successfully:', allData);
            } else {
                throw new Error(result.error || 'Failed to load data');
            }
        } catch (error) {
            console.error('API Error:', error);
            console.warn('Failed to load data from server');
            // Initialize with empty data structure if API fails
            allData = {
                programs: [],
                subjects: [],
                prerequisites: []
            };
            // Show error message to user
            showError('Failed to load data from server. Please check your connection and try again.');
        }
    }

    // Populate programs dropdown
    function populatePrograms() {
        if (!programSelect || !allData.programs) return;
        
        // Ensure allData.programs is an array before calling map
        const programsArray = Array.isArray(allData.programs) ? allData.programs : [];
        const programOptions = programsArray.map(program => 
            `<option value="${program.id}">${program.program_name}</option>`
        ).join('');
        
        programSelect.innerHTML = `
            <option selected>Choose a program...</option>
            ${programOptions}
        `;
    }

    // Populate subjects table
    function populateSubjectsTable() {
        const tbody = document.querySelector('tbody');
        if (!tbody || !allData.subjects) return;
        
        const selectedProgramId = programSelect ? programSelect.value : null;
        
        // Ensure allData.subjects is an array before filtering and mapping
        const subjectsArray = Array.isArray(allData.subjects) ? allData.subjects : [];
        let filteredSubjects = subjectsArray;
        if (selectedProgramId && selectedProgramId !== 'Choose a program...') {
            filteredSubjects = subjectsArray.filter(subject => 
                subject.program_id == selectedProgramId
            );
        }

        const tableRows = filteredSubjects.map(subject => {
            // Ensure allData.prerequisites is an array before using find
            const prerequisitesArray = Array.isArray(allData.prerequisites) ? allData.prerequisites : [];
            const prerequisiteData = prerequisitesArray.find(p => p.subject_id == subject.id);
            
            // Debug logging
            console.log(`Subject ${subject.subject_code} (ID: ${subject.id}):`, prerequisiteData);
            
            // Check for null, undefined, empty string, or missing prerequisites
            const prerequisites = (prerequisiteData && prerequisiteData.prerequisites && prerequisiteData.prerequisites.trim() !== '') 
                ? prerequisiteData.prerequisites 
                : 'N/A';
            
            return `
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${subject.subject_code}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${subject.subject_name}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${prerequisites}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                        <button type="button" class="btn-add bg-green-500 text-white font-bold py-2 px-4 rounded-full hover:bg-green-600 transition-colors duration-200 focus:outline-none" data-subject-id="${subject.id}" data-subject-name="${subject.subject_name}">
                            <i class="fas fa-plus-circle mr-1"></i>add prerequisite
                        </button>
                    </td>
                </tr>
            `;
        }).join('');

        tbody.innerHTML = tableRows;
        
        // Re-attach event listeners to new buttons
        attachButtonListeners();
    }

    // Attach event listeners to dynamically created buttons
    function attachButtonListeners() {
        const newAddButtons = document.querySelectorAll('.btn-add');
        newAddButtons.forEach(button => {
            button.addEventListener('click', (e) => {
                currentSubjectId = e.target.closest('.btn-add').dataset.subjectId;
                const subjectName = e.target.closest('.btn-add').dataset.subjectName;
                openPrerequisiteModal(currentSubjectId, subjectName);
            });
        });
    }

    // Open prerequisite modal
    async function openPrerequisiteModal(subjectId, subjectName) {
        try {
            // Update modal title
            const modalTitle = modal.querySelector('h5');
            if (modalTitle) {
                modalTitle.textContent = `Configure Prerequisites for: ${subjectName}`;
            }
            
            // Load available subjects for prerequisites
            await loadAvailableSubjects(subjectId);
            
            // Load current prerequisites
            await loadCurrentPrerequisites(subjectId);
            
            showModal();
        } catch (error) {
            console.error('Error opening modal:', error);
            showModal(); // Show modal anyway
        }
    }

    // Load available subjects for dropdown
    async function loadAvailableSubjects(excludeSubjectId) {
        const subjectSelect = modal ? modal.querySelector('select') : null;
        if (!subjectSelect || !allData.subjects) return;
        
        // Ensure allData.subjects is an array before filtering and mapping
        const subjectsArray = Array.isArray(allData.subjects) ? allData.subjects : [];
        const availableSubjects = subjectsArray.filter(subject => 
            subject.id != excludeSubjectId
        );
        
        const options = availableSubjects.map(subject => 
            `<option value="${subject.id}">${subject.subject_code} - ${subject.subject_name}</option>`
        ).join('');
        
        subjectSelect.innerHTML = `
            <option selected>Select Subject...</option>
            ${options}
        `;
    }

    // Load current prerequisites
    async function loadCurrentPrerequisites(subjectId) {
        try {
            const response = await fetch(`${API_BASE}?action=subject_prerequisites&subject_id=${subjectId}`);
            const result = await response.json();
            
            if (result.success && modal) {
                const currentInput = modal.querySelector('input[readonly]');
                if (currentInput) {
                    // Ensure result.data is an array before calling map
                    const dataArray = Array.isArray(result.data) ? result.data : [];
                    const prerequisites = dataArray.map(p => p.prerequisite_code).join(', ');
                    currentInput.value = prerequisites || 'N/A';
                }
            } else {
                // Handle case when result.success is false
                if (modal) {
                    const currentInput = modal.querySelector('input[readonly]');
                    if (currentInput) {
                        currentInput.value = 'N/A';
                    }
                }
            }
        } catch (error) {
            console.error('Error loading current prerequisites:', error);
            // Set fallback value
            if (modal) {
                const currentInput = modal.querySelector('input[readonly]');
                if (currentInput) {
                    currentInput.value = 'N/A';
                }
            }
        }
    }

    // Add prerequisite to list
    async function addPrerequisiteToList() {
        const subjectSelect = modal ? modal.querySelector('select') : null;
        if (!subjectSelect) {
            console.error('Subject select element not found');
            return;
        }
        
        const selectedSubjectId = subjectSelect.value;
        console.log('Selected subject ID:', selectedSubjectId);
        console.log('Current subject ID:', currentSubjectId);
        
        if (!selectedSubjectId || selectedSubjectId === 'Select Subject...') {
            showError('Please select a subject');
            return;
        }

        try {
            const requestData = {
                subject_id: currentSubjectId,
                prerequisite_subject_id: selectedSubjectId
            };
            
            console.log('Sending request to add prerequisite:', requestData);
            
            const response = await fetch(`${API_BASE}?action=add_prerequisite`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(requestData)
            });

            console.log('Response status:', response.status);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();
            console.log('Add prerequisite result:', result);
            
            if (result.success) {
                showSuccess('Prerequisite added successfully');
                await loadCurrentPrerequisites(currentSubjectId);
                await loadAllData(); // Refresh main table data
                populateSubjectsTable();
            } else {
                showError(result.error || 'Failed to add prerequisite');
            }
        } catch (error) {
            console.error('Error adding prerequisite:', error);
            showError('Failed to add prerequisite: ' + error.message);
        }
    }

    // Save all changes
    async function saveAllChanges() {
        try {
            showLoading();
            showSuccess('All changes saved successfully');
            hideLoading();
        } catch (error) {
            console.error('Error saving changes:', error);
            showError('Failed to save changes');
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
        console.error('CRAD Error:', message);
        alert(`Error: ${message}`);
    }

    function showSuccess(message) {
        console.log('CRAD Success:', message);
        alert(`Success: ${message}`);
    }

    // Basic modal functionality (fallback)
    if (modal && addButtons.length > 0) {
        // Event listeners for existing buttons
        addButtons.forEach(button => {
            button.addEventListener('click', () => {
                showModal();
            });
        });

        closeModalButtons.forEach(button => {
            button.addEventListener('click', hideModal);
        });

        // Close modal when clicking outside
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                hideModal();
            }
        });
    }

    // Event listeners
    if (programSelect) {
        programSelect.addEventListener('change', populateSubjectsTable);
    }

    // Add to list button in modal
    const addToListBtn = modal ? modal.querySelector('.bg-blue-600') : null;
    if (addToListBtn) {
        addToListBtn.addEventListener('click', addPrerequisiteToList);
    }

    // Save all changes button
    if (saveAllBtn) {
        saveAllBtn.addEventListener('click', saveAllChanges);
    }

    // Initialize the page
    initializePage();
});
