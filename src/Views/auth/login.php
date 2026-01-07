<?php
// src/Views/auth/login.php
error_log("Login View: Starting to render");

// Get errors from variables passed by controller
$login_err = '';
$username_err = $errors['username'] ?? '';
$password_err = $errors['password'] ?? '';

// Check for login error
if (isset($errors['login'])) {
    $login_err = $errors['login'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - NéoSanté</title>
    <link rel="stylesheet" href="<?php echo BASE_PATH; ?>assets/css/style.css">
    <style>
        body {
            background: #0f172a;/*linear-gradient(135deg, #667eea 0%, #764ba2 100%);*/
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
            padding: 20px;
        }
        
        .login-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 420px;
            width: 100%;
            padding: 40px;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .login-header h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .login-header p {
            color: #666;
            font-size: 14px;
        }
        
        .logo {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            color: white;
        }
        
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-danger {
            background-color: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            box-sizing: border-box;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-group.has-error .form-control {
            border-color: #c33;
        }
        
        .help-block {
            color: #c33;
            font-size: 13px;
            margin-top: 6px;
        }
        
        .btn-login {
            width: 100%;
            padding: 14px;
            background: #0f172a;/*linear-gradient(135deg, #667eea 0%, #764ba2 100%);*/
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        .footer-text {
            text-align: center;
            margin-top: 20px;
            color: #666;
            font-size: 13px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="logo">🏥</div>
            <h1>NéoSanté</h1>
            <p>Système d'Enregistrement des Nouveau-Nés</p>
        </div>

        <?php if (!empty($login_err)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($login_err); ?>
            </div>
        <?php endif; ?>

        <form action="<?php echo BASE_PATH; ?>auth/login" method="post">
            <div class="form-group <?php echo (!empty($username_err)) ? 'has-error' : ''; ?>">
                <label for="identifiant">Identifiant</label>
                <input 
                    type="text" 
                    name="identifiant" 
                    id="identifiant"
                    class="form-control" 
                    value="<?php echo htmlspecialchars($old_username); ?>" 
                    required
                    autofocus
                >
                <?php if ($username_err): ?>
                    <span class="help-block"><?php echo htmlspecialchars($username_err); ?></span>
                <?php endif; ?>
            </div>
            
            <div class="form-group <?php echo (!empty($password_err)) ? 'has-error' : ''; ?>">
                <label for="mot_de_passe">Mot de passe</label>
                <input 
                    type="password" 
                    name="mot_de_passe" 
                    id="mot_de_passe"
                    class="form-control" 
                    required
                >
                <?php if ($password_err): ?>
                    <span class="help-block"><?php echo htmlspecialchars($password_err); ?></span>
                <?php endif; ?>
            </div>
            
            <button type="submit" class="btn-login">
                Se Connecter
            </button>
        </form>
        
        <div class="footer-text">
            <?php echo HOSPITAL_NAME; ?><br>
            Version 1.0 - <?php echo date('Y'); ?>
        </div>
    </div>
</body>
</html>
<?php
error_log("Login View: Finished rendering");
?>