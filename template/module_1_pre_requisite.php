<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Admin - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="css/sidebar.css">
    <link rel="stylesheet" href="css/module_1_pre_requisite.css">
</head>
<body class="bg-gray-50 font-sans antialiased">
    <div class="flex h-screen overflow-hidden">

        <?php include 'php/sidebar.php'; ?>

        <div class="flex-1 overflow-auto p-6">
           
        <div class="bg-white p-8 rounded-xl shadow-lg w-full max-w-4xl">
        <h5 class="text-xl font-semibold text-gray-500 mb-4">Pre-requisite configuration</h5>
        <div class="border-t border-gray-300 mb-6"></div>

        <div class="mb-6">
            <label for="selectProgram" class="block text-sm font-medium text-gray-600 mb-1">Select Program</label>
            <select id="selectProgram" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                <option selected>Choose a program...</option>
                <option value="1">OJT</option>
                <option value="2">PRACTICUM101</option>
            </select>
        </div>

        <div class="my-6">
            <p class="text-gray-600"><i class="fas fa-list-ul mr-2 text-blue-600"></i>Subject list</p>
            <div class="mt-4 border border-gray-300 rounded-md overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="table-header">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider">Subject code</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider">Subject Name</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider">Prerequisite</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">CAPS101</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">Capstone 101</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">CAP102</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button type="button" class="btn-add bg-green-500 text-white font-bold py-2 px-4 rounded-full hover:bg-green-600 transition-colors duration-200 focus:outline-none">
                                    <i class="fas fa-plus-circle mr-1"></i>add prerequisite
                                </button>
                            </td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">ITE101</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">IT ELECTIVE 101</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">ITE102</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button type="button" class="btn-add bg-green-500 text-white font-bold py-2 px-4 rounded-full hover:bg-green-600 transition-colors duration-200 focus:outline-none">
                                    <i class="fas fa-plus-circle mr-1"></i>add prerequisite
                                </button>
                            </td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">PRAC101</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">PRACTICUM 101</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">PRAC102</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button type="button" class="btn-add bg-green-500 text-white font-bold py-2 px-4 rounded-full hover:bg-green-600 transition-colors duration-200 focus:outline-none">
                                    <i class="fas fa-plus-circle mr-1"></i>add prerequisite
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex justify-end mt-6">
            <button type="button" class="bg-blue-600 text-white font-semibold py-2 px-6 rounded-md shadow-md hover:bg-blue-700 transition-colors duration-200">
                save all changes
            </button>
        </div>
    </div>

    <!-- Modal -->
    <div id="prerequisiteModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 hidden">
        <div class="bg-gray-800 p-6 rounded-xl shadow-2xl w-full max-w-sm">
            <div class="flex justify-between items-center mb-4">
                <h5 class="text-xl font-bold text-white">Configure Prerequisites for: OJT / PRACTICUM101</h5>
                <button type="button" class="text-white text-2xl close-modal">&times;</button>
            </div>
            <div class="border-t border-gray-700 my-4"></div>

            <label for="prerequisiteSelect" class="text-gray-300 text-sm mb-2 block">Add prerequisites:</label>
            <div class="mb-4">
                <select id="prerequisiteSelect" class="w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-md text-white focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    <option selected>Select Subject...</option>
                    <option value="1">CAPS101</option>
                    <option value="2">ITE101</option>
                    <option value="3">PRAC101</option>
                </select>
            </div>
            <button class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded-md hover:bg-blue-700 transition-colors duration-200 mb-4">
                Add to the list:
            </button>

            <label for="currentPrerequisites" class="text-gray-300 text-sm mb-2 block">Current prerequisites:</label>
            <div class="mb-4">
                <input type="text" id="currentPrerequisites" class="w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-md text-white read-only:cursor-not-allowed" value="PRACTICUM102" readonly>
            </div>

            <div class="flex justify-end pt-4">
                <button class="bg-gray-600 text-white font-semibold py-2 px-4 rounded-md hover:bg-gray-700 transition-colors duration-200 close-modal">
                    Close
                </button>
            </div>
        </div>
    </div>


        </div>
    </div>
    <script src="js/module_1_pre_requisites.js"></script>
</body>
</html>