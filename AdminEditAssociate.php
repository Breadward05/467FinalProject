<?php
    // Admin page: edit one sales associate
    require 'AdminFunctions.php';

    $pdo = dbConnect();
    $errors = array();
    $username = $_GET['username'] ?? '';

    // save changes
    if (isset($_POST['save']))
    {
        $errors = validateAssociate($pdo, false);

        if (count($errors) == 0)
        {
            $sql = 'UPDATE users SET password = :password, name = :name, address = :address, commission = :commission WHERE username = :username';
            $prep = $pdo->prepare($sql);
            $prep->execute(array(
                ':password' => $_POST['password'],
                ':name' => trim($_POST['name']),
                ':address' => trim($_POST['address']),
                ':commission' => $_POST['commission'],
                ':username' => $username)
            );

            header('Location: AdminAssociates.php?updated=' . urlencode($username));
            exit;
        }

        $associate = $_POST;
    }
    else
    {
        // load the associate
        $prep = $pdo->prepare('SELECT * FROM users WHERE username = :username');
        $prep->execute(array(':username' => $username));
        $associate = $prep->fetch();

        if (!$associate)
        {
            echo 'Associate not found. <a href="AdminAssociates.php">Back</a>';
            exit;
        }
    }
?>

<html>
    <head>
        <title>Admin - Edit Associate</title>
    </head>
    <body>
        <h2>Plant Repair Services: Administration</h2>
        <a href="AdminAssociates.php">Associates</a> | <a href="AdminQuoteSearch.php">Quotes</a>

        <h3>Edit Associate: <?php echo h($username); ?></h3>

        <?php
            foreach ($errors as $error)
            {
                echo '<p style="color:red">' . h($error) . '</p>';
            }
        ?>

        <form method="POST">
            <input type="text" name="name" value="<?php echo h($associate['name']); ?>" /> Name
            <br />
            <input type="password" name="password" value="<?php echo h($associate['password']); ?>" /> Password
            <br />
            <input type="text" name="commission" value="<?php echo h($associate['commission']); ?>" /> Accumulated Commission
            <br />
            <input type="text" name="address" size="40" value="<?php echo h($associate['address']); ?>" /> Address
            <br />
            <input type="submit" name="save" value="Save" />
            <a href="AdminAssociates.php">Cancel</a>
        </form>
        <p>(User ID can't be changed because quotes are saved under it.)</p>
    </body>
</html>
