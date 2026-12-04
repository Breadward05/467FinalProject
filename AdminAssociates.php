<?php
    // Admin page: view, add and delete sales associates
    require 'AdminFunctions.php';

    $pdo = dbConnect();
    $errors = array();
    $message = '';

    // add new associate
    if (isset($_POST['add']))
    {
        $errors = validateAssociate($pdo, true);

        if (count($errors) == 0)
        {
            $sql = 'INSERT INTO users (username, password, name, address, commission) VALUES (:username, :password, :name, :address, :commission)';
            $prep = $pdo->prepare($sql);
            $prep->execute(array(
                ':username' => trim($_POST['username']),
                ':password' => $_POST['password'],
                ':name' => trim($_POST['name']),
                ':address' => trim($_POST['address']),
                ':commission' => $_POST['commission'])
            );

            $message = 'Associate ' . trim($_POST['name']) . ' added.';
            $_POST = array(); // clear the form
        }
    }

    // delete associate
    if (isset($_POST['delete']))
    {
        $prep = $pdo->prepare('DELETE FROM users WHERE username = :username');
        $prep->execute(array(':username' => $_POST['delete']));

        $message = 'Associate ' . $_POST['delete'] . ' deleted.';
    }

    // message after coming back from the edit page
    if (isset($_GET['updated']))
    {
        $message = 'Associate ' . $_GET['updated'] . ' updated.';
    }

    // get all associates
    $prep = $pdo->prepare("SELECT username, name, address, commission FROM users WHERE role = 'sales_associate' ORDER BY name");
    $prep->execute();
    $rows = $prep->fetchAll();
?>

<html>
    <head>
        <title>Admin - Sales Associates</title>
    </head>
    <body>
        <h2>Plant Repair Services: Administration</h2>
        <a href="AdminAssociates.php">Associates</a> | <a href="AdminQuoteSearch.php">Quotes</a>

        <h3>Our Sales Associates</h3>

        <?php
            if ($message != '')
            {
                echo '<p style="color:green">' . h($message) . '</p>';
            }

            foreach ($errors as $error)
            {
                echo '<p style="color:red">' . h($error) . '</p>';
            }
        ?>

        <table border="1" cellpadding="5">
            <tr>
                <th>User ID</th>
                <th>Name</th>
                <th>Address</th>
                <th>Commission</th>
                <th></th>
            </tr>
            <?php
                foreach ($rows as $row)
                {
                    echo '<tr>';
                    echo '<td>' . h($row['username']) . '</td>';
                    echo '<td>' . h($row['name']) . '</td>';
                    echo '<td>' . h($row['address']) . '</td>';
                    echo '<td>$' . number_format($row['commission'], 2) . '</td>';
                    echo '<td>';
                    echo '<a href="AdminEditAssociate.php?username=' . urlencode($row['username']) . '">Edit</a> ';
                    echo '<form method="POST" style="display:inline" onsubmit="return confirm(\'Delete this associate?\')">';
                    echo '<button type="submit" name="delete" value="' . h($row['username']) . '">Delete</button>';
                    echo '</form>';
                    echo '</td>';
                    echo '</tr>';
                }
            ?>
        </table>

        <p><?php echo count($rows); ?> associates found</p>

        <h3>Add New Associate</h3>
        <form method="POST">
            <input type="text" name="name" value="<?php echo h($_POST['name'] ?? ''); ?>" /> Name
            <br />
            <input type="text" name="username" value="<?php echo h($_POST['username'] ?? ''); ?>" /> User ID
            <br />
            <input type="password" name="password" /> Password
            <br />
            <input type="text" name="commission" value="<?php echo h($_POST['commission'] ?? '0'); ?>" /> Accumulated Commission
            <br />
            <input type="text" name="address" size="40" value="<?php echo h($_POST['address'] ?? ''); ?>" /> Address
            <br />
            <input type="submit" name="add" value="Add new associate" />
        </form>
    </body>
</html>
