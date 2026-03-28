<?php
header("Content-Type: application/json");
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Resume Upload Directory
$uploadDir = "uploads/";
if (!is_dir($uploadDir)) {
    // Attempt to create directory with permissions, true for recursive
    if (!mkdir($uploadDir, 0777, true)) {
        echo json_encode(["status" => "error", "message" => "Failed to create upload directory."]);
        exit;
    }
}

// Sanitize and get input
$firstName = htmlspecialchars(trim($_POST['first-name'] ?? ''));
$lastName = htmlspecialchars(trim($_POST['last-name'] ?? ''));
$email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$phone = htmlspecialchars(trim($_POST['phone'] ?? ''));
$qualification = htmlspecialchars(trim($_POST['qualification'] ?? ''));
$university = htmlspecialchars(trim($_POST['university'] ?? ''));
$passingYear = htmlspecialchars(trim($_POST['passing-year'] ?? ''));
$position = htmlspecialchars(trim($_POST['position'] ?? ''));
$experience = htmlspecialchars(trim($_POST['experience'] ?? ''));
$consent = isset($_POST['consent']) ? true : false; // Check if consent is set and true

// --- Server-Side Strict Validation ---
$errors = [];

if (empty($firstName) || strlen($firstName) < 2 || strlen($firstName) > 50) {
    $errors[] = "First name is required and must be between 2 and 50 characters.";
}
if (empty($lastName) || strlen($lastName) < 2 || strlen($lastName) > 50) {
    $errors[] = "Last name is required and must be between 2 and 50 characters.";
}

if (empty($email)) {
    $errors[] = "Email address is required.";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Invalid email address format.";
}

// Basic phone number validation (e.g., exactly 10 digits for India)
if (empty($phone)) {
    $errors[] = "Phone number is required.";
} elseif (!preg_match('/^\d{10}$/', $phone)) {
    $errors[] = "Invalid phone number format. Must be exactly 10 digits.";
}

if (empty($qualification)) {
    $errors[] = "Highest qualification is required.";
}
if (empty($university) || strlen($university) < 2 || strlen($university) > 100) {
    $errors[] = "University/Institution is required and must be between 2 and 100 characters.";
}
if (empty($passingYear)) {
    $errors[] = "Year of Passing is required.";
}

// Experience fields are conditionally required based on 'fresher' status
// 'N/A' and 'Fresher' are values set by client-side JS for freshers
if ($position !== 'Fresher' && $position !== 'N/A') {
    if (empty($position) || strlen($position) < 2 || strlen($position) > 100) {
        $errors[] = "Position is required for experienced candidates and must be between 2 and 100 characters.";
    }
    if (empty($experience)) {
        $errors[] = "Years of Experience is required for experienced candidates.";
    }
}

if (!$consent) {
    $errors[] = "Consent to terms and conditions is required.";
}

// File upload validation
$resumeFileName = "";
if (isset($_FILES["resume"]) && $_FILES["resume"]["error"] === UPLOAD_ERR_OK) {
    $resumeTmp = $_FILES["resume"]["tmp_name"];
    $resumeName = basename($_FILES["resume"]["name"]);
    $resumeExt = strtolower(pathinfo($resumeName, PATHINFO_EXTENSION));
    $allowedTypes = ["pdf", "doc", "docx"]; // Allowed extensions
    $maxFileSize = 2 * 1024 * 1024; // 2 MB in bytes

    if ($_FILES["resume"]["size"] > $maxFileSize) {
        $errors[] = "Resume file size exceeds 2MB limit.";
    }
    if (!in_array($resumeExt, $allowedTypes)) {
        $errors[] = "Only PDF, DOC, DOCX resume files are allowed.";
    }

    // If no errors so far, attempt to move the uploaded file
    if (empty($errors)) {
        $newFileName = uniqid('resume_') . "." . $resumeExt; // Add a prefix for clarity
        $targetPath = $uploadDir . $newFileName;

        if (!move_uploaded_file($resumeTmp, $targetPath)) {
            $errors[] = "Resume upload failed due to a server error. Please try again.";
            // Log the error for debugging
            error_log("Failed to move uploaded file from {$resumeTmp} to {$targetPath}");
        } else {
            $resumeFileName = $targetPath;
        }
    }
} else {
    // If resume is required, and it's not uploaded or had an error
    // UPLOAD_ERR_NO_FILE means no file was uploaded
    if (!isset($_FILES["resume"]) || $_FILES["resume"]["error"] === UPLOAD_ERR_NO_FILE) {
        $errors[] = "Resume file is required.";
    } else {
        // Handle other upload errors
        $phpFileUploadErrors = array(
            UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the upload_max_filesize directive in php.ini.',
            UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form.',
            UPLOAD_ERR_PARTIAL => 'The uploaded file was only partially uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload.',
        );
        $errors[] = "Resume file upload error: " . ($phpFileUploadErrors[$_FILES["resume"]["error"]] ?? 'Unknown error') . ".";
        error_log("Resume upload error code: " . $_FILES["resume"]["error"]);
    }
}


if (!empty($errors)) {
    echo json_encode(["status" => "error", "message" => implode(" ", $errors)]);
    exit;
}

// Build application data
$application = [
    "first_name" => $firstName,
    "last_name" => $lastName,
    "email" => $email,
    "phone" => $phone,
    "qualification" => $qualification,
    "university" => $university,
    "passing_year" => $passingYear,
    "position" => $position,
    "experience" => $experience,
    "resume" => $resumeFileName, // This will be the path to the uploaded file
    "submitted_at" => date("Y-m-d H:i:s")
];

// Save to JSON
$applicationsFile = "applications.json";
$appData = [];

// Check if file exists and is not empty before decoding
if (file_exists($applicationsFile) && filesize($applicationsFile) > 0) {
    $jsonData = file_get_contents($applicationsFile);
    $decodedData = json_decode($jsonData, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $appData = $decodedData;
    } else {
        // Log JSON decoding error, but proceed with empty array
        error_log("Error decoding applications.json: " . json_last_error_msg());
    }
}

// Check for duplicate email submissions
foreach ($appData as $existingApplication) {
    if ($existingApplication['email'] === $email) {
        // If a duplicate is found, delete the recently uploaded resume file
        if (file_exists($resumeFileName)) {
            unlink($resumeFileName);
        }
        echo json_encode(["status" => "error", "message" => "An application with this email address already exists."]);
        exit;
    }
}

// Append new application
$appData[] = $application;

// Save back to file
if (file_put_contents($applicationsFile, json_encode($appData, JSON_PRETTY_PRINT))) {
    // --- Send Confirmation Email ---
    $to = $email;
    $subject = "SWEWS Job Application Confirmation - " . $firstName . " " . $lastName;
    $message = "Dear " . $firstName . ",\n\n";
    $message .= "Thank you for your application to SWEWS Jio Careers. We have received your application for the " . $position . " position.\n\n";
    $message .= "Your application details:\n";
    $message .= "Name: " . $firstName . " " . $lastName . "\n";
    $message .= "Email: " . $email . "\n";
    $message .= "Phone: " . $phone . "\n";
    $message .= "Highest Qualification: " . $qualification . "\n";
    $message .= "University: " . $university . "\n";
    $message .= "Year of Passing: " . $passingYear . "\n";
    $message .= "Position Applied For: " . $position . "\n";
    $message .= "Years of Experience: " . $experience . "\n";
    $message .= "Submitted On: " . date("Y-m-d H:i:s") . "\n\n";
    $message .= "We will review your application and get back to you shortly.\n\n";
    $message .= "Sincerely,\n";
    $message .= "The SWEWS Jio Careers Team\n";

    // IMPORTANT: Replace 'no-reply@yourdomain.com' with a valid email address on your server's domain
    $headers = "From: SWEWS Jio Careers <no-reply@yourdomain.com>\r\n";
    $headers .= "Reply-To: no-reply@yourdomain.com\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    // Attempt to send email
    if (@mail($to, $subject, $message, $headers)) { // Add @ here
        echo json_encode(["status" => "success", "message" => "Application submitted successfully and confirmation email sent."]);
    } else {
        // Log email sending failure
        error_log("Failed to send confirmation email to {$email}. Mail function returned false.");
        echo json_encode(["status" => "success", "message" => "Application submitted successfully. Failed to send confirmation email."]);
    }
} else {
    // Log file writing failure
    error_log("Failed to write application data to applications.json.");
    echo json_encode(["status" => "error", "message" => "Could not save application data to JSON file."]);
}
?>
