<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>CSV Upload System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .header {
            padding: 30px;
            border-bottom: 1px solid #e0e0e0;
        }

        h1 {
            font-size: 24px;
            color: #333;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #666;
            font-size: 14px;
        }

        .upload-section {
            padding: 30px;
            border-bottom: 1px solid #e0e0e0;
        }

        .upload-area {
            border: 2px dashed #ccc;
            border-radius: 8px;
            padding: 40px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #fafafa;
        }

        .upload-area:hover {
            border-color: #4CAF50;
            background: #f0f8f0;
        }

        .upload-area.dragging {
            border-color: #4CAF50;
            background: #e8f5e9;
        }

        .upload-icon {
            font-size: 48px;
            color: #999;
            margin-bottom: 15px;
        }

        .upload-text {
            font-size: 16px;
            color: #666;
            margin-bottom: 10px;
        }

        .upload-hint {
            font-size: 14px;
            color: #999;
        }

        #fileInput {
            display: none;
        }

        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s;
            margin-top: 15px;
        }

        .btn:hover {
            background: #45a049;
        }

        .btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        .history-section {
            padding: 30px;
        }

        .section-title {
            font-size: 18px;
            color: #333;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #f5f5f5;
        }

        th {
            text-align: left;
            padding: 12px;
            font-weight: 600;
            color: #666;
            font-size: 14px;
            border-bottom: 2px solid #e0e0e0;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #e0e0e0;
            font-size: 14px;
            color: #333;
        }

        tr:hover {
            background: #fafafa;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-processing {
            background: #cfe2ff;
            color: #084298;
        }

        .status-completed {
            background: #d1e7dd;
            color: #0f5132;
        }

        .status-failed {
            background: #f8d7da;
            color: #842029;
        }

        .progress-info {
            font-size: 12px;
            color: #666;
            margin-top: 4px;
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: white;
            padding: 16px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            display: none;
            z-index: 1000;
            min-width: 300px;
        }

        .notification.show {
            display: block;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .notification.success {
            border-left: 4px solid #4CAF50;
        }

        .notification.error {
            border-left: 4px solid #f44336;
        }

        .notification.info {
            border-left: 4px solid #2196F3;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>CSV File Upload System</h1>
            <p class="subtitle">Upload CSV files to import product data. Files are processed in the background.</p>
        </div>

        <div class="upload-section">
            <div class="upload-area" id="uploadArea">
                <div class="upload-icon">📁</div>
                <div class="upload-text">Drag and drop your CSV file here</div>
                <div class="upload-hint">or click to browse</div>
                <input type="file" id="fileInput" accept=".csv">
                <button class="btn" id="uploadBtn" style="display:none;">Upload File</button>
            </div>
        </div>

        <div class="history-section">
            <h2 class="section-title">Upload History</h2>
            <div class="table-container">
                <table id="uploadsTable">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>File Name</th>
                            <th>Status</th>
                            <th>Progress</th>
                        </tr>
                    </thead>
                    <tbody id="uploadsBody">
                        <tr>
                            <td colspan="4" class="empty-state">
                                <div class="empty-state-icon">📋</div>
                                <div>No uploads yet. Upload a CSV file to get started.</div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="notification" id="notification">
        <div id="notificationMessage"></div>
    </div>

    <script>
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('fileInput');
        const uploadBtn = document.getElementById('uploadBtn');
        const uploadsBody = document.getElementById('uploadsBody');
        let selectedFile = null;

        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

        uploadArea.addEventListener('click', (e) => {
            if (e.target !== uploadBtn) {
                fileInput.click();
            }
        });

        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                selectedFile = e.target.files[0];
                uploadArea.querySelector('.upload-text').textContent = selectedFile.name;
                uploadBtn.style.display = 'inline-block';
            }
        });

        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragging');
        });

        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragging');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragging');
            
            if (e.dataTransfer.files.length > 0) {
                selectedFile = e.dataTransfer.files[0];
                fileInput.files = e.dataTransfer.files;
                uploadArea.querySelector('.upload-text').textContent = selectedFile.name;
                uploadBtn.style.display = 'inline-block';
            }
        });

        uploadBtn.addEventListener('click', async (e) => {
            e.stopPropagation();
            
            if (!selectedFile) return;

            const formData = new FormData();
            formData.append('file', selectedFile);

            uploadBtn.disabled = true;
            uploadBtn.textContent = 'Uploading...';

            try {
                const response = await fetch('/api/file-uploads', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: formData
                });

                const data = await response.json();

                if (response.ok) {
                    if (data.is_duplicate) {
                        showNotification('This file has already been uploaded', 'info');
                    } else {
                        showNotification('File uploaded successfully and queued for processing', 'success');
                    }
                    
                    selectedFile = null;
                    fileInput.value = '';
                    uploadArea.querySelector('.upload-text').textContent = 'Drag and drop your CSV file here';
                    uploadBtn.style.display = 'none';
                    
                    loadUploads();
                } else {
                    showNotification('Upload failed: ' + (data.message || 'Unknown error'), 'error');
                }
            } catch (error) {
                showNotification('Upload failed: ' + error.message, 'error');
            } finally {
                uploadBtn.disabled = false;
                uploadBtn.textContent = 'Upload File';
            }
        });

        async function loadUploads() {
            try {
                const response = await fetch('/api/file-uploads');
                const uploads = await response.json();

                if (uploads.length === 0) {
                    uploadsBody.innerHTML = `
                        <tr>
                            <td colspan="4" class="empty-state">
                                <div class="empty-state-icon">📋</div>
                                <div>No uploads yet. Upload a CSV file to get started.</div>
                            </td>
                        </tr>
                    `;
                } else {
                    uploadsBody.innerHTML = uploads.map(upload => createUploadRow(upload)).join('');
                }
            } catch (error) {
                console.error('Failed to load uploads:', error);
            }
        }

        function createUploadRow(upload) {
            const date = new Date(upload.created_at);
            const timeAgo = getTimeAgo(date);
            
            let progressText = '';
            if (upload.status === 'completed') {
                progressText = `<div class="progress-info">✓ Created: ${upload.created_count} | Updated: ${upload.updated_count}</div>`;
            } else if (upload.status === 'processing' && upload.total_rows) {
                const percentage = Math.round((upload.processed_rows / upload.total_rows) * 100);
                progressText = `<div class="progress-info">${upload.processed_rows} / ${upload.total_rows} rows (${percentage}%)</div>`;
            } else if (upload.status === 'failed') {
                progressText = `<div class="progress-info" style="color:#d32f2f;">Error: ${upload.error_message || 'Unknown error'}</div>`;
            }

            return `
                <tr data-upload-id="${upload.id}">
                    <td>
                        ${date.toLocaleString()}<br>
                        <small style="color:#999;">(${timeAgo})</small>
                    </td>
                    <td>${upload.original_filename}</td>
                    <td>
                        <span class="status-badge status-${upload.status}">${upload.status}</span>
                    </td>
                    <td>${progressText}</td>
                </tr>
            `;
        }

        function getTimeAgo(date) {
            const seconds = Math.floor((new Date() - date) / 1000);
            
            if (seconds < 60) return seconds + ' seconds ago';
            const minutes = Math.floor(seconds / 60);
            if (minutes < 60) return minutes + ' minute' + (minutes > 1 ? 's' : '') + ' ago';
            const hours = Math.floor(minutes / 60);
            if (hours < 24) return hours + ' hour' + (hours > 1 ? 's' : '') + ' ago';
            const days = Math.floor(hours / 24);
            return days + ' day' + (days > 1 ? 's' : '') + ' ago';
        }

        function showNotification(message, type = 'info') {
            const notification = document.getElementById('notification');
            const messageEl = document.getElementById('notificationMessage');
            
            messageEl.textContent = message;
            notification.className = 'notification ' + type + ' show';
            
            setTimeout(() => {
                notification.classList.remove('show');
            }, 5000);
        }

        let pollingInterval;

        function startPolling() {
            pollingInterval = setInterval(() => {
                loadUploads();
            }, 3000);
        }

        function stopPolling() {
            if (pollingInterval) {
                clearInterval(pollingInterval);
            }
        }

        loadUploads();
        startPolling();

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                stopPolling();
            } else {
                startPolling();
            }
        });
    </script>
</body>
</html>