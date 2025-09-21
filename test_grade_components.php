<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Grade Components - Subject Specific</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 p-8">
    <div class="max-w-4xl mx-auto">
        <h1 class="text-3xl font-bold text-gray-800 mb-8">Test Grade Components - Subject Specific</h1>
        
        <div class="bg-white p-6 rounded-lg shadow-md mb-6">
            <h2 class="text-xl font-semibold mb-4">Database Structure Test</h2>
            <div id="db-test-results" class="space-y-2"></div>
            <button onclick="testDatabase()" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                Test Database Structure
            </button>
        </div>

        <div class="bg-white p-6 rounded-lg shadow-md mb-6">
            <h2 class="text-xl font-semibold mb-4">API Test</h2>
            <div class="grid grid-cols-2 gap-4 mb-4">
                <select id="program-select" class="border rounded px-3 py-2">
                    <option value="">Select Program</option>
                </select>
                <select id="subject-select" class="border rounded px-3 py-2">
                    <option value="">Select Subject</option>
                </select>
            </div>
            <div id="api-test-results" class="space-y-2 mb-4"></div>
            <div class="space-x-2">
                <button onclick="loadPrograms()" class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600">
                    Load Programs
                </button>
                <button onclick="loadSubjects()" class="bg-yellow-500 text-white px-4 py-2 rounded hover:bg-yellow-600">
                    Load Subjects
                </button>
                <button onclick="loadComponents()" class="bg-purple-500 text-white px-4 py-2 rounded hover:bg-purple-600">
                    Load Components for Subject
                </button>
                <button onclick="testAddComponent()" class="bg-red-500 text-white px-4 py-2 rounded hover:bg-red-600">
                    Test Add Component
                </button>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-xl font-semibold mb-4">Results</h2>
            <div id="results" class="space-y-2"></div>
        </div>
    </div>

    <script>
        const API_BASE = 'template/php/module_2_grade_weightening_backend.php';
        
        async function testDatabase() {
            const resultsDiv = document.getElementById('db-test-results');
            resultsDiv.innerHTML = '<div class="text-blue-600">Testing database structure...</div>';
            
            try {
                // Test basic API connection
                const response = await fetch(API_BASE);
                const result = await response.json();
                
                if (result.success) {
                    resultsDiv.innerHTML = `
                        <div class="text-green-600"><i class="fas fa-check"></i> Database connection successful</div>
                        <div class="text-sm text-gray-600">Programs: ${result.data.programs.length}</div>
                        <div class="text-sm text-gray-600">Subjects: ${result.data.subjects.length}</div>
                        <div class="text-sm text-gray-600">Grade Components: ${result.data.grade_components.length}</div>
                    `;
                } else {
                    resultsDiv.innerHTML = `<div class="text-red-600"><i class="fas fa-times"></i> Database test failed: ${result.error}</div>`;
                }
            } catch (error) {
                resultsDiv.innerHTML = `<div class="text-red-600"><i class="fas fa-times"></i> Error: ${error.message}</div>`;
            }
        }

        async function loadPrograms() {
            try {
                const response = await fetch(`${API_BASE}?action=programs`);
                const result = await response.json();
                
                const select = document.getElementById('program-select');
                select.innerHTML = '<option value="">Select Program</option>';
                
                if (result.success && result.data) {
                    result.data.forEach(program => {
                        const option = document.createElement('option');
                        option.value = program.id;
                        option.textContent = program.program_name;
                        select.appendChild(option);
                    });
                    addResult('Programs loaded successfully', 'success');
                }
            } catch (error) {
                addResult(`Error loading programs: ${error.message}`, 'error');
            }
        }

        async function loadSubjects() {
            const programId = document.getElementById('program-select').value;
            if (!programId) {
                addResult('Please select a program first', 'error');
                return;
            }

            try {
                const response = await fetch(`${API_BASE}?action=subjects&program_id=${programId}`);
                const result = await response.json();
                
                const select = document.getElementById('subject-select');
                select.innerHTML = '<option value="">Select Subject</option>';
                
                if (result.success && result.data) {
                    result.data.forEach(subject => {
                        const option = document.createElement('option');
                        option.value = subject.id;
                        option.textContent = `${subject.subject_code} - ${subject.subject_name}`;
                        select.appendChild(option);
                    });
                    addResult('Subjects loaded successfully', 'success');
                }
            } catch (error) {
                addResult(`Error loading subjects: ${error.message}`, 'error');
            }
        }

        async function loadComponents() {
            const subjectId = document.getElementById('subject-select').value;
            if (!subjectId) {
                addResult('Please select a subject first', 'error');
                return;
            }

            try {
                const response = await fetch(`${API_BASE}?action=grade_components&subject_id=${subjectId}`);
                const result = await response.json();
                
                if (result.success && result.data) {
                    addResult(`Components loaded for subject: ${result.data.length} components found`, 'success');
                    result.data.forEach(component => {
                        addResult(`- ${component.component_name} (ID: ${component.id}, Subject: ${component.subject_id || 'Template'})`, 'info');
                    });
                }
            } catch (error) {
                addResult(`Error loading components: ${error.message}`, 'error');
            }
        }

        async function testAddComponent() {
            const subjectId = document.getElementById('subject-select').value;
            if (!subjectId) {
                addResult('Please select a subject first', 'error');
                return;
            }

            const componentName = prompt('Enter component name:');
            if (!componentName) return;

            try {
                const response = await fetch(`${API_BASE}?action=add_component`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        component_name: componentName,
                        description: `Test component: ${componentName}`,
                        subject_id: parseInt(subjectId)
                    })
                });

                const result = await response.json();
                
                if (result.success) {
                    addResult(`Component "${componentName}" added successfully (ID: ${result.component_id})`, 'success');
                } else {
                    addResult(`Failed to add component: ${result.error}`, 'error');
                }
            } catch (error) {
                addResult(`Error adding component: ${error.message}`, 'error');
            }
        }

        function addResult(message, type) {
            const resultsDiv = document.getElementById('results');
            const div = document.createElement('div');
            
            let iconClass, colorClass;
            switch (type) {
                case 'success':
                    iconClass = 'fas fa-check';
                    colorClass = 'text-green-600';
                    break;
                case 'error':
                    iconClass = 'fas fa-times';
                    colorClass = 'text-red-600';
                    break;
                case 'info':
                    iconClass = 'fas fa-info';
                    colorClass = 'text-blue-600';
                    break;
                default:
                    iconClass = 'fas fa-circle';
                    colorClass = 'text-gray-600';
            }
            
            div.innerHTML = `<div class="${colorClass}"><i class="${iconClass}"></i> ${message}</div>`;
            resultsDiv.appendChild(div);
            resultsDiv.scrollTop = resultsDiv.scrollHeight;
        }

        // Auto-load programs on page load
        document.addEventListener('DOMContentLoaded', () => {
            testDatabase();
            loadPrograms();
        });

        // Auto-load subjects when program changes
        document.getElementById('program-select').addEventListener('change', loadSubjects);
    </script>
</body>
</html>
