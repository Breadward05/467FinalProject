<?php
    session_start();

    // if a login attempt was made
    if (isset($_POST['login']))
    {
        // connect to db
        try
        {
            $dsn = "mysql:host=courses;dbname=z2076145";
            $pdo = new PDO($dsn, "z2076145", "2005Mar16");
        }
        catch (PDOexception $err)
        {
            echo "Failure connecting to database: " . $err->getMessage();
        }

        // search for any username + password matches
        $loginSQL = 'SELECT * FROM users WHERE username = :username AND password = :password';
        $prep = $pdo->prepare($loginSQL);
        $re = $prep->execute(array(':username' => $_POST['username'], ':password' => $_POST['password']));
        $result = $prep->fetchAll();

        // if there is a username + password match, save the username and go to the initialize quote page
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