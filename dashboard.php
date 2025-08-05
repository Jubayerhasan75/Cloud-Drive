<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}
include 'db.php';
$user_id = $_SESSION['user_id'];

// Get current folder ID
$current_folder = isset($_GET['folder_id']) ? (int)$_GET['folder_id'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Dashboard - File Repository</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
      min-height: 100vh;
      color: #eee;
      padding: 30px;
      display: flex;
      justify-content: center;
      align-items: flex-start;
    }
    .container {
      background: rgba(255,255,255,0.07);
      backdrop-filter: blur(12px);
      border-radius: 20px;
      box-shadow: 0 15px 40px rgba(0,0,0,0.5);
      width: 1100px;
      padding: 30px 40px 80px; /* added more bottom padding to prevent overlap */
      min-height: 80vh;
    }
    .top-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-bottom: 1px solid rgba(255,255,255,0.15);
      padding-bottom: 20px;
      margin-bottom: 25px;
    }
    .top-bar h2 {
      color: #fff;
      font-weight: 700;
      font-size: 28px;
    }
    .logout-btn {
      background: #e84545;
      color: white;
      padding: 10px 18px;
      border: none;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      transition: background-color 0.3s ease;
      box-shadow: none; /* Removed all glow */
    }
    .logout-btn:hover {
      background: #c23333;
      box-shadow: none;
    }

    .flash-message {
      padding: 15px;
      margin: 20px 0;
      border-radius: 12px;
      text-align: center;
      font-weight: 600;
      font-size: 16px;
    }
    .success {
      background: #1abc9c22;
      color: #1abc9c;
      border: 1px solid #1abc9c55;
    }
    .error {
      background: #e74c3c22;
      color: #e74c3c;
      border: 1px solid #e74c3c55;
    }

    .breadcrumbs {
      font-size: 15px;
      margin-bottom: 30px;
      color: #a0b7c2;
      text-align: center;
      user-select: none;
    }
    .breadcrumbs .breadcrumb a {
      color: #45a7c9;
      text-decoration: none;
      font-weight: 600;
    }
    .breadcrumbs .breadcrumb a:hover {
      text-decoration: underline;
    }
    .breadcrumbs span {
      margin-left: 8px;
      font-weight: 600;
      color: #eee;
    }

    .actions {
      text-align: center;
      margin-bottom: 30px;
    }
    .actions button {
      background: #1abc9c;
      border: none;
      color: #fff;
      font-weight: 700;
      font-size: 16px;
      padding: 12px 26px;
      margin: 0 12px;
      border-radius: 12px;
      cursor: pointer;
      transition: background-color 0.3s, transform 0.3s;
      box-shadow: none; /* Removed glow */
    }
    .actions button:hover {
      background: #16a085;
      transform: translateY(-3px);
      box-shadow: none;
    }

    /* Professional spacing for section headings and empty texts */
    h3 {
      margin-bottom: 25px;
      font-weight: 700;
      font-size: 24px;
      color: #ddd;
    }
    /* Space between heading and "No folders/files found" */
    .empty-message {
      margin-top: 20px;
      margin-bottom: 45px;
      font-size: 18px;
      color: #999;
      font-weight: 600;
      text-align: center;
      user-select: none;
    }

    /* Add extra top margin before Your Files to avoid folder zoom overlap */
    #your-files-section {
      margin-top: 70px; /* bigger space so zoomed folder box does not clash */
    }

    .file-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill,minmax(200px,1fr));
      gap: 22px;
    }

    .grid-item {
      background: rgba(255,255,255,0.05);
      border-radius: 16px;
      overflow: visible; /* allow label visible when zoomed */
      box-shadow: 0 4px 12px rgba(0,0,0,0.25);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      cursor: pointer;
      display: flex;
      flex-direction: column;
      justify-content: flex-start;
      user-select: none;
      position: relative;
      z-index: 1;
    }
    .grid-item:hover {
      transform: scale(1.1);
      box-shadow: 0 15px 40px rgba(0,0,0,0.45);
      z-index: 10; /* show on top */
    }

    .item-icon {
      height: 140px;
      background: rgba(255,255,255,0.1);
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 15px;
      user-select: none;
    }
    .folder-icon {
      color: #fbbc04;
      font-size: 72px;
      filter: drop-shadow(0 1px 1px rgba(0,0,0,0.5));
    }
    .file-icon {
      font-size: 56px;
      color: #b0bec5;
      filter: drop-shadow(0 1px 1px rgba(0,0,0,0.4));
    }

    .preview-image {
      max-width: 100%;
      max-height: 140px;
      object-fit: contain;
      border-radius: 12px;
      filter: drop-shadow(0 1px 3px rgba(0,0,0,0.5));
    }

    .item-info {
      padding: 12px 16px 20px;
      border-top: 1px solid rgba(255,255,255,0.12);
      text-align: center;
      user-select: text;
      position: relative;
      z-index: 20;
    }
    .item-name {
      font-weight: 600;
      font-size: 16px;
      color: #ddd;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      margin-top: 10px; /* spacing from icon */
      user-select: text;
    }

    .item-actions {
      background: rgba(255,255,255,0.08);
      padding: 10px 12px;
      border-top: 1px solid rgba(255,255,255,0.12);
      display: flex;
      justify-content: space-around;
      user-select: none;
    }
    .action-btn {
      background: none;
      border: none;
      color: #80deea;
      font-size: 18px;
      cursor: pointer;
      transition: color 0.3s;
      user-select: none;
    }
    .action-btn:hover {
      color: #00bcd4;
    }
    .delete-btn:hover {
      color: #ef5350;
    }

    /* Modal styles */
    .modal {
      display: none;
      position: fixed;
      top: 0; left: 0;
      width: 100vw;
      height: 100vh;
      background: rgba(0,0,0,0.7);
      z-index: 1000;
      justify-content: center;
      align-items: center;
      user-select: none;
    }
    .modal-content {
      background: rgba(255,255,255,0.07);
      backdrop-filter: blur(15px);
      width: 400px;
      border-radius: 20px;
      padding: 25px 30px;
      box-shadow: 0 10px 40px rgba(0,0,0,0.6);
      color: #eee;
    }
    .modal-header {
      font-size: 20px;
      font-weight: 700;
      margin-bottom: 20px;
      text-align: center;
      user-select: none;
    }
    .modal-footer {
      display: flex;
      justify-content: center;
      gap: 15px;
      margin-top: 25px;
    }
    .modal-footer button {
      padding: 10px 24px;
      border-radius: 12px;
      border: none;
      cursor: pointer;
      font-weight: 700;
      font-size: 15px;
      transition: background-color 0.3s, transform 0.3s;
      user-select: none;
    }
    .modal-cancel {
      background: rgba(255,255,255,0.15);
      color: #ccc;
    }
    .modal-cancel:hover {
      background: rgba(255,255,255,0.3);
      color: #fff;
    }
    .modal-submit {
      background: #00bcd4;
      color: #111;
      box-shadow: none;
    }
    .modal-submit:hover {
      background: #0097a7;
      color: #eee;
      transform: scale(1.05);
    }

    input[type="text"], select {
      width: 100%;
      padding: 12px;
      margin: 12px 0;
      border: none;
      border-radius: 12px;
      font-size: 15px;
      outline: none;
      background: rgba(255,255,255,0.15);
      color: #eee;
      transition: background-color 0.3s ease;
      user-select: text;
    }
    input[type="text"]:focus, select:focus {
      background: rgba(255,255,255,0.3);
    }

  </style>
</head>
<body>
  <div class="container">
    <div class="top-bar">
      <h2>Cloud Drive</h2>
      <a href="logout.php" class="logout-btn">Logout</a>
    </div>

    <!-- Flash Messages -->
    <?php if (isset($_SESSION['success'])): ?>
      <div class="flash-message success">
        <?php echo $_SESSION['success']; ?>
      </div>
      <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
      <div class="flash-message error">
        <?php echo $_SESSION['error']; ?>
      </div>
      <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <!-- Breadcrumb Navigation -->
    <div class="breadcrumbs">
      <div class="breadcrumb">
        <a href="dashboard.php">My Drive</a>
        <?php
        if ($current_folder) {
            $folder_result = $conn->query("SELECT folder_name FROM folders WHERE id=$current_folder");
            if ($folder_result->num_rows > 0) {
                $folder_row = $folder_result->fetch_assoc();
                echo " &gt; ";
                echo "<span>" . htmlspecialchars($folder_row['folder_name']) . "</span>";
            }
        }
        ?>
      </div>
    </div>

    <div class="actions">
      <button onclick="document.getElementById('folderModal').style.display='flex'">
        <i class="fas fa-folder-plus"></i> New Folder
      </button>
      <button onclick="document.getElementById('uploadModal').style.display='flex'">
        <i class="fas fa-file-upload"></i> Upload File
      </button>
    </div>

    <!-- Folders Section -->
    <h3>Your Folders</h3>
    <div class="file-grid">
      <?php
      $folder_query = $current_folder 
          ? "SELECT * FROM folders WHERE user_id=$user_id AND parent_id=$current_folder"
          : "SELECT * FROM folders WHERE user_id=$user_id AND parent_id IS NULL";
      
      $folders = $conn->query($folder_query);
      
      if ($folders->num_rows > 0) {
          while ($folder = $folders->fetch_assoc()) {
            echo "<div class='grid-item'>";
            echo "<div class='item-icon'>";
            echo "<i class='fas fa-folder folder-icon'></i>";
            echo "</div>";
            echo "<div class='item-info'>";
            echo "<div class='item-name'>" . htmlspecialchars($folder['folder_name']) . "</div>";
            echo "</div>";
            echo "<div class='item-actions'>";
            echo "<a href='dashboard.php?folder_id={$folder['id']}' class='action-btn' title='Open'><i class='fas fa-folder-open'></i></a>";
            echo "<button class='action-btn' title='Rename' onclick='openRenameFolderModal({$folder['id']}, \"{$folder['folder_name']}\")'><i class='fas fa-edit'></i></button>";
            echo "<a href='delete_folder.php?id={$folder['id']}' class='action-btn delete-btn' title='Delete'><i class='fas fa-trash'></i></a>";
            echo "</div>";
            echo "</div>";
          }
      } else {
          echo "<p class='empty-message'>No folders found</p>";
      }
      ?>
    </div>

    <!-- Files Section -->
    <div id="your-files-section">
      <h3>Your Files</h3>
      <div class="file-grid">
        <?php
        $file_query = $current_folder 
            ? "SELECT * FROM files WHERE user_id=$user_id AND folder_id=$current_folder ORDER BY uploaded_at DESC"
            : "SELECT * FROM files WHERE user_id=$user_id AND folder_id IS NULL ORDER BY uploaded_at DESC";
        
        $files = $conn->query($file_query);
        
        if ($files->num_rows > 0) {
            while ($file = $files->fetch_assoc()) {
              $is_image = strpos($file['file_type'], 'image/') === 0;
              $file_icon = getFileIcon($file['file_type']);
              
              echo "<div class='grid-item'>";
              echo "<div class='item-icon'>";
              
              if ($is_image) {
                  echo "<img src='{$file['filepath']}' alt='" . htmlspecialchars($file['filename']) . "' class='preview-image'>";
              } else {
                  echo "<i class='fas $file_icon file-icon'></i>";
              }
              
              echo "</div>";
              echo "<div class='item-info'>";
              echo "<div class='item-name'>" . htmlspecialchars($file['filename']) . "</div>";
              echo "</div>";
              echo "<div class='item-actions'>";
              echo "<a href='{$file['filepath']}' download class='action-btn' title='Download'><i class='fas fa-download'></i></a>";
              echo "<button class='action-btn' title='Rename' onclick='openRenameFileModal({$file['id']}, \"" . addslashes($file['filename']) . "\")'><i class='fas fa-edit'></i></button>";
              echo "<a href='delete.php?id={$file['id']}' class='action-btn delete-btn' title='Delete'><i class='fas fa-trash'></i></a>";
              echo "</div>";
              echo "</div>";
            }
        } else {
            echo "<p class='empty-message'>No files found</p>";
        }
        
        function getFileIcon($file_type) {
          $icons = [
            'image/' => 'fa-file-image',
            'audio/' => 'fa-file-audio',
            'video/' => 'fa-file-video',
            'application/pdf' => 'fa-file-pdf',
            'application/msword' => 'fa-file-word',
            'application/vnd.ms-excel' => 'fa-file-excel',
            'application/vnd.ms-powerpoint' => 'fa-file-powerpoint',
            'text/' => 'fa-file-alt',
            'application/zip' => 'fa-file-archive',
            'default' => 'fa-file'
          ];
          
          foreach ($icons as $prefix => $icon) {
            if (strpos($file_type, $prefix) === 0) {
              return $icon;
            }
          }
          
          return $icons['default'];
        }
        ?>
      </div>
    </div>
  </div>

<!-- New Folder Modal -->
  <div class="modal" id="folderModal">
    <div class="modal-content">
      <div class="modal-header">Create New Folder</div>
      <form action="create_folder.php" method="POST">
        <input type="text" name="folder_name" placeholder="Folder Name" required>
        <input type="hidden" name="parent_id" value="<?php echo $current_folder; ?>">
        <div class="modal-footer">
          <button type="button" class="modal-cancel" onclick="document.getElementById('folderModal').style.display='none'">Cancel</button>
          <button type="submit" class="modal-submit">Create</button>
        </div>
      </form>
    </div>
  </div>

  <!-- File Upload Modal -->
  <div class="modal" id="uploadModal">
    <div class="modal-content">
      <div class="modal-header">Upload File</div>
      <form action="upload.php" method="POST" enctype="multipart/form-data">
        <input type="text" name="filename" placeholder="File Name" required>
        
        <select name="folder_id">
          <option value="">-- Select Folder (optional) --</option>
          <?php
          $folders = $conn->query("SELECT * FROM folders WHERE user_id=$user_id");
          while ($folder = $folders->fetch_assoc()) {
            $selected = $folder['id'] == $current_folder ? 'selected' : '';
            echo "<option value='{$folder['id']}' $selected>{$folder['folder_name']}</option>";
          }
          ?>
        </select>
        
        <input type="file" name="file" required style="margin-top:15px;">
        
        <div class="modal-footer">
          <button type="button" class="modal-cancel" onclick="document.getElementById('uploadModal').style.display='none'">Cancel</button>
          <button type="submit" class="modal-submit">Upload</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Rename Folder Modal -->
  <div class="modal" id="renameFolderModal">
    <div class="modal-content">
      <div class="modal-header">Rename Folder</div>
      <form action="rename.php" method="POST">
        <input type="hidden" name="type" value="folder">
        <input type="hidden" name="id" id="renameFolderId">
        <input type="text" name="new_name" id="renameFolderName" required>
        <div class="modal-footer">
          <button type="button" class="modal-cancel" onclick="document.getElementById('renameFolderModal').style.display='none'">Cancel</button>
          <button type="submit" class="modal-submit">Rename</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Rename File Modal -->
  <div class="modal" id="renameFileModal">
    <div class="modal-content">
      <div class="modal-header">Rename File</div>
      <form action="rename.php" method="POST">
        <input type="hidden" name="type" value="file">
        <input type="hidden" name="id" id="renameFileId">
        <input type="text" name="new_name" id="renameFileName" required>
        <div class="modal-footer">
          <button type="button" class="modal-cancel" onclick="document.getElementById('renameFileModal').style.display='none'">Cancel</button>
          <button type="submit" class="modal-submit">Rename</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    // Open rename folder modal with data
    function openRenameFolderModal(id, name) {
      document.getElementById('renameFolderId').value = id;
      document.getElementById('renameFolderName').value = name;
      document.getElementById('renameFolderModal').style.display = 'flex';
    }
    // Open rename file modal with data
    function openRenameFileModal(id, name) {
      document.getElementById('renameFileId').value = id;
      document.getElementById('renameFileName').value = name;
      document.getElementById('renameFileModal').style.display = 'flex';
    }
    // Close modals when clicking outside them
    window.addEventListener('click', function(event) {
      ['folderModal', 'uploadModal', 'renameFolderModal', 'renameFileModal'].forEach(id => {
        const modal = document.getElementById(id);
        if (event.target === modal) modal.style.display = 'none';
      });
    });
  </script>
</body>
</html>