<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Admin - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/module_2_grade_weightening.css">
</head>
<body class="bg-gray-50 font-sans antialiased">
    <div class="flex h-screen overflow-hidden">

        <?php include 'php/sidebar.php'; ?>

        <div class="flex-1 overflow-auto p-6">
           
        <div class="bg-white p-8 rounded-xl shadow-lg w-full max-w-4xl custom-card">
        <h5 class="text-xl font-semibold text-gray-500 mb-4">Grade Weighting Setup</h5>
        <div class="border-t border-gray-300 mb-6"></div>

        <div class="mb-6">
            <h6 class="font-medium text-gray-700 mb-4">Select Course to Configure</h6>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <select class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <option selected>Choose a Program</option>
                    <option value="1">Program A</option>
                    <option value="2">Program B</option>
                </select>
                <select class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <option selected>Choose a Course</option>
                    <option value="1">Course X</option>
                    <option value="2">Course Y</option>
                </select>
                <button type="button" id="create-draft-btn" class="w-full flex items-center justify-center text-white bg-blue-500 hover:bg-blue-600 font-semibold py-2 px-4 rounded-md transition-colors duration-200 focus:outline-none">
                    Create a Draft <i class="fas fa-edit ml-2"></i>
                </button>
            </div>
        </div>

        <!-- Existing Weightings Section -->
        <div class="bg-white p-8 rounded-xl shadow-lg w-full max-w-6xl custom-card mt-6">
            <div class="flex justify-between items-center mb-4">
                <h5 class="text-xl font-semibold text-gray-500">Published Grade Weightings</h5>
                <button type="button" id="refresh-weightings-btn" class="text-blue-500 hover:text-blue-700">
                    <i class="fas fa-sync-alt mr-2"></i>Refresh
                </button>
            </div>
            <div class="border-t border-gray-300 mb-6"></div>
            
            <div id="weightings-container" class="space-y-4">
                <div id="weightings-loading" class="text-center py-8 text-gray-500">
                    <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                    <p>Loading weightings...</p>
                </div>
            </div>
        </div>

        </div>
    </div>

    <!-- Modal -->
    <div id="weightingModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white p-6 rounded-xl shadow-2xl w-full max-w-xl">
            <div class="flex justify-between items-center mb-4">
                <h5 class="text-lg font-bold text-gray-700">Configure Grade Weighting</h5>
                <button type="button" class="text-gray-500 text-2xl close-modal">&times;</button>
            </div>
            <div class="border-t border-gray-300 mb-4"></div>
            <p class="text-gray-600 text-sm mb-4">Set the percentage for each component. The total must be 100%.</p>

            <form id="grade-items-form">
                <!-- Example grade items -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-4">
                    <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md" value="Attendance/Participation" readonly>
                    <input type="number" class="w-full px-3 py-2 border border-gray-300 rounded-md" value="10">
                    <button type="button" class="text-gray-500 text-2xl"><i class="fas fa-trash-alt"></i></button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-4">
                    <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md" value="Quiz/Assignment" readonly>
                    <input type="number" class="w-full px-3 py-2 border border-gray-300 rounded-md" value="20">
                    <button type="button" class="text-gray-500 text-2xl"><i class="fas fa-trash-alt"></i></button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-4">
                    <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md" value="Project" readonly>
                    <input type="number" class="w-full px-3 py-2 border border-gray-300 rounded-md" value="30">
                    <button type="button" class="text-gray-500 text-2xl"><i class="fas fa-trash-alt"></i></button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-4">
                    <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md" value="Final Exam" readonly>
                    <input type="number" class="w-full px-3 py-2 border border-gray-300 rounded-md" value="40">
                    <button type="button" class="text-gray-500 text-2xl"><i class="fas fa-trash-alt"></i></button>
                </div>
            </form>

            <div class="flex items-center justify-between mt-6">
                <button type="button" id="addItemBtn" class="flex items-center text-white btn-blue-add font-semibold py-2 px-4 rounded-md transition-colors duration-200 focus:outline-none">
                    <i class="fas fa-plus mr-2"></i> Add Item
                </button>
                <div class="total-box">
                    Total: <span id="total-percentage">100</span>%
                </div>
            </div>
            <div class="flex justify-end mt-4">
                <button type="button" class="text-white btn-green-save font-semibold py-2 px-6 rounded-md shadow-md transition-colors duration-200">
                    <i class="fas fa-check-circle mr-2"></i> Save & Publish
                </button>
            </div>
        </div>
    </div>

    <!-- Edit Weighting Modal -->
    <div id="editWeightingModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white p-6 rounded-xl shadow-2xl w-full max-w-2xl">
            <div class="flex justify-between items-center mb-4">
                <h5 class="text-lg font-bold text-gray-700">Edit Grade Weighting</h5>
                <button type="button" class="text-gray-500 text-2xl close-edit-modal">&times;</button>
            </div>
            <div class="border-t border-gray-300 mb-4"></div>
            
            <div id="edit-weighting-info" class="bg-blue-50 p-4 rounded-lg mb-4">
                <h6 class="font-semibold text-blue-800">Editing:</h6>
                <p class="text-blue-600" id="edit-subject-info">Subject information will appear here</p>
            </div>

            <form id="edit-grade-items-form">
                <!-- Grade items will be populated here -->
            </form>

            <div class="flex items-center justify-between mt-6">
                <div class="total-box">
                    Total: <span id="edit-total-percentage">0</span>%
                </div>
                <div class="space-x-3">
                    <button type="button" class="bg-gray-500 hover:bg-gray-600 text-white font-semibold py-2 px-4 rounded-md close-edit-modal">
                        Cancel
                    </button>
                    <button type="button" id="save-edit-btn" class="bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-4 rounded-md">
                        <i class="fas fa-save mr-2"></i>Save Changes
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteConfirmModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 hidden">
        <div class="bg-white p-6 rounded-xl shadow-2xl w-full max-w-md">
            <div class="flex items-center mb-4">
                <i class="fas fa-exclamation-triangle text-red-500 text-2xl mr-3"></i>
                <h5 class="text-lg font-bold text-gray-700">Confirm Deletion</h5>
            </div>
            <div class="border-t border-gray-300 mb-4"></div>
            
            <p class="text-gray-600 mb-4">Are you sure you want to delete this grade weighting configuration?</p>
            <div id="delete-weighting-info" class="bg-red-50 p-3 rounded-lg mb-4">
                <p class="text-red-700 font-medium" id="delete-subject-info">Subject information will appear here</p>
            </div>
            <p class="text-sm text-gray-500 mb-6">This action cannot be undone.</p>

            <div class="flex justify-end space-x-3">
                <button type="button" class="bg-gray-500 hover:bg-gray-600 text-white font-semibold py-2 px-4 rounded-md close-delete-modal">
                    Cancel
                </button>
                <button type="button" id="confirm-delete-btn" class="bg-red-500 hover:bg-red-600 text-white font-semibold py-2 px-4 rounded-md">
                    <i class="fas fa-trash mr-2"></i>Delete
                </button>
            </div>
        </div>
    </div>

    <script src="js/module_2_grade_weightening.js"></script>
</body>
</html>