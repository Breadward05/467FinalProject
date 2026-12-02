<?php
    // shared code for the admin sales associate pages

    // connect to db
    function dbConnect()
    {
        try
        {
            $dsn = "mysql:host=courses;dbname=z2076145";
            $pdo = new PDO($dsn, "z2076145", "2005Mar16");
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            return $pdo;
        }
        catch (PDOexception $err)
        {
            echo "Failure connecting to database: " . $err->getMessage();
            exit;
        }
    }

    // escape text before putting it on the page
    function h($text)
    {
        return htmlspecialchars($text);
    }

    // check the form fields, returns a list of error messages
    // $isNew is true when adding (username has to be checked for duplicates)
    function validateAssociate($pdo, $isNew)
    {
        $errors = array();

        if (trim($_POST['name']) == '')
        {
            $errors[] = 'Name is required.';
        }

        if ($isNew)
        {
            if (trim($_POST['username']) == '')
            {
                $errors[] = 'User ID is required.';
            }
            else
            {
                $prep = $pdo->prepare('SELECT * FROM users WHERE username = :username');
                $prep->execute(array(':username' => trim($_POST['username'])));
                if (count($prep->fetchAll()) > 0)
                {
                    $errors[] = 'User ID is already taken.';
                }
            }
        }

        if ($_POST['password'] == '')
        {
            $errors[] = 'Password is required.';
        }

        if (!is_numeric($_POST['commission']) || $_POST['commission'] < 0)
        {
            $errors[] = 'Commission must be a number 0 or higher.';
        }

        if (trim($_POST['address']) == '')
        {
            $errors[] = 'Address is required.';
        }

        return $errors;
    }
?>
