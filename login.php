<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Zamboanga Tour Guide Login</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@1,400&display=swap" rel="stylesheet">

<link rel="stylesheet" href="../bootstrap-5.3.8-dist/css/bootstrap.min.css">

<style>

    :root {
        --accent-gold: #EA9E1A; 
        --accent-gold-dark: #C27803;
        --text-main: #0F172A;
        --font-main: 'Inter', sans-serif;
        --font-serif: 'Playfair Display', serif;
    }

    body {
        margin: 0;
        min-height: 100vh; 
        font-family: var(--font-main);
        /* Italic Font Style */
        font-style: italic; 
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 15px; 
        
        background: url('zc.png') no-repeat center center;
        background-size: cover;
        background-attachment: fixed;
    }

    body::before {
        content: '';
        position: fixed; top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0, 0, 0, 0.4);
        z-index: -1;
    }

    .login-card {
        width: 100%;
        max-width: 320px; 
        /* SOFT CORNERS (Not sharp, not round) */
        border-radius: 7px; 
        overflow: hidden;
        box-shadow: 0 15px 35px rgba(0,0,0,0.3);
        background-color: rgba(255, 255, 255, 0.95); 
        backdrop-filter: blur(8px);
    }

    .login-header {
        position: relative;
        padding: 1.5rem 1rem 1rem 1rem;
        text-align: center;
        color: #fff;
        background: url('png.jpeg') no-repeat center center;
        background-size: cover;
    }

    .login-header::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background: linear-gradient(to bottom, rgba(0,0,0,0.3), rgba(0,0,0,0.7));
    }

    .login-header img, .login-header h3 { position: relative; z-index: 1; }

    .login-header img {
        width: 60px; 
        border-radius: 50%;
        margin-bottom: 0.5rem; 
        border: 2px solid rgba(255,255,255,0.9);
        box-shadow: 0 4px 10px rgba(0,0,0,0.3);
    }

    .login-header h3 { 
        margin: 0; 
        font-family: var();
        font-weight: 700; 
        font-size: 1.25rem; 
        letter-spacing: 0.02em;
    }

    .login-body { padding: 1.5rem; }

    .form-floating { margin-bottom: 12px !important; }
    
    .form-floating > .form-control {
        /* SOFT RADIUS HERE */
        border-radius: 15px; 
        border: 1px solid #ced4da;
        height: calc(3rem + 2px); 
        line-height: 1.25;
        font-size: 0.9rem;
    }
    
    .form-floating > label {
        padding: 0.75rem 0.75rem;
        font-size: 0.85rem;
    }

    .form-floating > .form-control:focus {
        border-color: var(--accent-gold);
        box-shadow: 0 0 0 0.2rem rgba(234, 158, 26, 0.25);
    }

    /* Button Styles - Softer Radius */
    .btn-primary {
        background-color: #007AFF;
        border: none;
        color: white;
        padding: 8px;
        /* SOFT RADIUS HERE */
        border-radius: 15px;
        font-weight: 600;
        font-size: 0.95rem;
        transition: 0.3s;
        box-shadow: 0 4px 10px hsla(267, 83%, 51%, 0.20);
    }
    
    .btn-primary:hover {
        background-color: var(--accent-gold-dark) !important;
        transform: translateY(-1px);
    }

    /* Link Styles */
    .login-body a {
        color: #007AFF;
        text-decoration: none;
        font-weight: 600;
        transition: 0.2s;
    }
    .login-body a:hover { color: var(--accent-gold); text-decoration: underline; }

    #error-message {
        font-size: 0.8rem; text-align: center; margin-bottom: 10px;
        color: #dc3545; background: rgba(220, 53, 69, 0.1);
        padding: 6px; border-radius: 10px;
        display: none; font-style: normal; 
    }
    #error-message.show { display: block; animation: fadeIn 0.3s ease; }

    @keyframes fadeIn { from { opacity: 0; transform: translateY(-5px); } to { opacity: 1; transform: translateY(0); } }
</style>
</head>
<body>

<div class="login-card">
    <div class="login-header">
        <img src="Seal_of_Zamboanga_City.png" alt="Zamboanga City Logo">
        <h3>Welcome to<br>Zamboanga City</h3>
    </div>
    <div class="login-body">
        <form id="loginForm">
            <div id="error-message"></div>

            <div class="form-floating">
                <input type="email" class="form-control" id="email" name="email" placeholder="Email" required>
                <label for="email">Email address</label>
            </div>

            <div class="form-floating mb-3">
                <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                <label for="password">Password</label>
            </div>

            <button type="submit" class="btn btn-primary w-100 mb-2">Login</button>

            <div class="text-center text-muted" style="font-size: 0.85rem;">
                <p class="mb-1">Don't have an account? <a href="registration.php">Register</a></p>
                <p class="mb-0"><a href="forgot-password.php" style="color: #6c757d; font-weight: normal; font-size: 0.8rem;">Forgot Password?</a></p>
            </div>
        </form>
    </div>
</div>

<script src="../bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById("loginForm").addEventListener("submit", async function(e) {
    e.preventDefault();

    const form = e.target;
    const formData = new FormData(form);
    const errorDiv = document.getElementById("error-message");
    const loginBtn = form.querySelector('button[type="submit"]');
    
    errorDiv.classList.remove("show");
    loginBtn.innerHTML = 'Logging in...';
    loginBtn.disabled = true;

    try {
        const response = await fetch("login-process.php", {
            method: "POST",
            body: formData
        });
        
        const text = await response.text();
        let result;
        try {
            result = JSON.parse(text);
        } catch (err) {
            throw new Error("Invalid server response");
        }

        if (result.success) {
            if (result.user_type === "guide") {
                window.location.href = "../guide/-dashboard.php";
            } else if (result.user_type === "admin") {
                window.location.href = "../admin/admin-dashboard.php";
            } else {
                window.location.href = "../user/home.php";
            }
        } else {
            errorDiv.textContent = result.message;
            errorDiv.classList.add("show");
            loginBtn.innerHTML = 'Login';
            loginBtn.disabled = false;
        }
    } catch (err) {
        errorDiv.textContent = "Something went wrong. Please check your connection.";
        errorDiv.classList.add("show");
        loginBtn.innerHTML = 'Login';
        loginBtn.disabled = false;
    }
});
</script>
</body>
</html>