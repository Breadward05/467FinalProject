<?php
    if (isset($_POST['quoteRedir']))
    {
        header('Location: InitialQuote.php');
    }
?>

<html>
    <head>
        <title>Quote Editor</title>
    </head>
    <body>
        <?php
            session_start();

            try
            {
                $dsn = "mysql:host=courses;dbname=z2076145";
                $pdo = new PDO($dsn, "z2076145", "2005Mar16");
            }
            catch(PDOexception $err)
            {
                echo "Failure connecting to database: " . $err->getMessage();
            }
        ?>

        <form action = '#' method='POST'>

        <input type = 'submit' name = 'quoteRedir' value = 'CustomerPage' />

        <?php
            $sql = 'SELECT * FROM quotes';
            $prep = $pdo->prepare($sql);
            $re = $prep->execute();
            $rows = $prep->fetchAll();

            quoteOutput($rows);
        ?>

        </form>
    </body>
</html>

<?php
    function quoteOutput($rows)
    {
        echo '<table>';
        echo '<tr>';
        echo '<th>Quote ID</th>';
        echo '<th>Customer ID</th>';
        echo '<th>Secret Notes</th>';
        echo '<th>Contact</th>';
        echo '</tr>';

        outputRows($rows);

        echo '</table>';
    }

    function outputRows($rowSet)
    {
        for ($i = 0; $i < count($rowSet); $i++)
        {
            echo '<tr>';
            for ($y = 0; $y < count($rowSet[$i]); $y++)
            {
                echo '<td>' . $rowSet[$i][$y] . '</td>';
            }

            echo '<td><input type="submit" name="' . $rowSet[$i][0] . '" value = "Edit Quote" /> </td>';

            if (isset($_POST[$rowSet[$i][0]]))
            {
                $_SESSION['"' . $rowSet[$i][0] . '"'] = "set";
            }

            if (isset($_POST['addItem' . $rowSet[$i][0] . 'Edit']))
            {
                $_SESSION['addItem' . $rowSet[$i][0] . 'Edit']++;
            }

            if (isset($_POST['removeItem' . $rowSet[$i][0] . 'Edit']))
            {
                $_SESSION['addItem' . $rowSet[$i][0] . 'Edit']--;
            }

            if (isset($_POST['cancelQuote' . $rowSet[$i][0] . '']))
            {
                unset($_SESSION['"' . $rowSet[$i][0] . '"']);
                unset($_SESSION['addItem' . $quoteID . 'Edit']);
            }

            if (isset($_POST['editQuote' . $rowSet[$i][0] .'']))
            {
                $dsn = "mysql:host=courses;dbname=z2076145";
                $pdo = new PDO($dsn, "z2076145", "2005Mar16");

                $quoteUpdateSQL = 'UPDATE quotes SET secretNotes = :secretNotes, contact = :contact WHERE quoteID = :quoteID';
                $prep = $pdo->prepare($quoteUpdateSQL);
                $re = $prep->execute(array(':secretNotes' => $_POST['secretNotes' . $rowSet[$i][0] . ''], ':contact' => $_POST['customerEmail' . $rowSet[$i][0] . ''], ':quoteID' => $rowSet[$i][0]));

                $deleteOldLISQL = 'DELETE FROM lineItems WHERE quoteID = :quoteID';
                $prep = $pdo->prepare($deleteOldLISQL);
                $re = $prep->execute(array(':quoteID' => $rowSet[$i][0]));

                $quoteID = $rowSet[$i][0];

                for ($y = 0; $y < $_SESSION['addItem' . $rowSet[$i][0] . 'Edit']; $y++)
                {
                    $LIDesc = 'LIDesc' . $rowSet[$i][0] . ':' . $y . '';
                    $cost = 'cost' . $rowSet[$i][0] . ':' . $y . '';

                    $LIInsertSQL = 'INSERT INTO lineItems Values(0, :quoteID, :LIDesc, :cost)';
                    $prep = $pdo->prepare($LIInsertSQL);
                    $re = $prep->execute(array(':quoteID' => $quoteID, ':LIDesc' => $_POST[$LIDesc], ':cost' => $_POST[$cost]));
                }

                unset($_POST['editQuote' . $rowSet[$i][0] .'']);
                unset($_SESSION['addItem' . $quoteID . 'Edit']);
            }

            if (isset($_SESSION['"' . $rowSet[$i][0] . '"']))
            {
                openQuote($rowSet[$i][0]);
            }

            echo '</tr>';
        }
    }

    function openQuote($quoteID)
    {
        echo '</table>';

        $preVals = getPreVals($quoteID);

        if (!isset($_SESSION['addItem' . $quoteID . 'Edit']))
        {
            $_SESSION['addItem' . $quoteID . 'Edit'] = count($preVals);
        }

        for ($i = 0; $i < $_SESSION['addItem' . $quoteID . 'Edit']; $i++)
        {
            echo '<input type="text" name="LIDesc' . $quoteID . ':' . $i . '" value = "' . $preVals[$i][2] . '" /> Line Item Desc';
            echo '<input type="text" name="cost' . $quoteID . ':' . $i . '" value = "' . $preVals[$i][3] . '"  /> Item Cost';
            echo "<br />";
        }

        echo '<input type="submit" name="addItem' . $quoteID . 'Edit" value="Add Item" />';
        echo '<input type="submit" name="removeItem' . $quoteID . 'Edit" value="Remove Item" />';
        echo '<br /><br />';

        echo '<input type="text" name="customerEmail' . $quoteID . '" /> Customer Email';
        echo '<input type="text" name="secretNotes' . $quoteID . '" /> Secret Notes (optional)';
        echo '<br />';

        echo '<input type="submit" name="editQuote' . $quoteID . '" value="Submit Quote" />';
        echo '<input type="submit" name="cancelQuote' . $quoteID . '" value="Cancel Quote" />';

        echo '<table>';
    }

    function getPreVals($quoteID)
    {

        $dsn = "mysql:host=courses;dbname=z2076145";
        $pdo = new PDO($dsn, "z2076145", "2005Mar16");

        $getLISQL = 'SELECT * FROM lineItems WHERE quoteID = :quoteID';
        $prep = $pdo->prepare($getLISQL);
        $re = $prep->execute(array(':quoteID' => $quoteID));

        return $prep->fetchAll();
    }
?>