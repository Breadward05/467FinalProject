<?php
    session_start();

    if (isset($_POST['login']))
    {
        try
        {
            $dsn = "mysql:host=courses;dbname=z2076145";
            $pdo = new PDO($dsn, "z2076145", "2005Mar16");
        }
        catch (PDOexception $err)
        {
            echo "Failure connecting to database: " . $err->getMessage();
        }

        $loginSQL = 'SELECT * FROM users WHERE username = :username AND password = :password';
        $prep = $pdo->prepare($loginSQL);
        $re = $prep->execute(array(':username' => $_POST['username'], ':password' => $_POST['password']));
        $result = $prep->fetchAll();

        if (count($result) > 0)
        {
            $_SESSION['username'] = $_POST['username'];
            header('Location: InitialQuote.php');
        }
    }
?>

<html>
    <head>
        <title>Login</title>
    </head>
    <body>
        <form action = '#' method = 'POST'>
            <input type = 'text' name = 'username' /> Username
            <br />
            <input type = 'password' name = 'password' /> Password
            <br />
            <input type = 'submit' name = 'login' value = 'Login' />
        </form>
    </body>
</html>