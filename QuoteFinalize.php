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
            // keep session variables through searches and edits
            session_start();

            if (isset($_SESSION['successfulFinalization']))
            {
                //echo 'Quote ' . $_SESSION['successfulFinalization'] . ' finalized';
                unset($_SESSION['successfulFinalization']);
            }

            // connect to db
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
            // get all quotes that the sales associate can edit
            $sql = 'SELECT quote_id, quote_status, creation_date, sales_person, customer_id, price, contact, secret_notes FROM Quotes WHERE quote_status = \'ordered\'';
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
        echo '<th>Quote Status</th>';
        echo '<th>Creation Date</th>';
        echo '<th>Sales person</th>';
        echo '<th>Customer ID</th>';
        echo '<th>Price</th>';
        echo '<th>Contact</th>';
        echo '<th>Secret Notes</th>';
        echo '</tr>';

        outputRows($rows);

        echo '</table>';
    }

    function outputRows($rowSet)
    {
        // for every quote
        for ($i = 0; $i < count($rowSet); $i++)
        {
            echo '<tr>';
            // output each cell
            for ($y = 0; $y < count($rowSet[$i]); $y++)
            {
                echo '<td>' . $rowSet[$i][$y] . '</td>';
            }

            echo '<td><input type="submit" name="' . $rowSet[$i][0] . '" value = "Edit Quote" /> </td>';

            if (isset($_POST[$rowSet[$i][0]]))
            {
                $_SESSION['"' . $rowSet[$i][0] . 'Edit"'] = "set";
            }

            // increment line item count
            if (isset($_POST['addItem' . $rowSet[$i][0] . 'Edit']))
            {
                $_SESSION['addItem' . $rowSet[$i][0] . 'Edit']++;
            }

            // decrement line item count
            if (isset($_POST['removeItem' . $rowSet[$i][0] . 'Edit']))
            {
                $_SESSION['addItem' . $rowSet[$i][0] . 'Edit']--;
            }

            if (isset($_POST['cancelEdit' . $rowSet[$i][0] . '']))
            {
                unset($_SESSION['"' . $rowSet[$i][0] . 'Edit"']);
                unset($_SESSION['addItem' . $rowSet[$i][0] . 'Edit']);
            }

            // edit quote
            if (isset($_POST['editQuote' . $rowSet[$i][0] .'']))
            {
                updateQuote($rowSet[$i][0]);

                unset($_POST['editQuote' . $rowSet[$i][0] .'']);
                unset($_SESSION['addItem' . $rowSet[$i][0] . 'Edit']);
            }

            // edit and finalize quote
            if (isset($_POST['finalizeQuote' . $rowSet[$i][0] .'']))
            {
                $quoteID = $rowSet[$i][0];

                updateQuote($quoteID);

                $dsn = "mysql:host=courses;dbname=z2076145";
                $pdo = new PDO($dsn, "z2076145", "2005Mar16");

                $quoteFinalizeSQL = 'UPDATE Quotes SET quote_status = \'finalized\' WHERE quote_id = :quoteID';
                $prep = $pdo->prepare($quoteFinalizeSQL);
                $re = $prep->execute(array(':quoteID' => $quoteID));

                echo 'Quote ' . $quoteID . ' finalized';

                unset($_POST['finalizeQuote' . $quoteID .'']);
                unset($_SESSION['addItem' . $quoteID . 'Edit']);
                unset($_SESSION['"' . $rowSet[$i][0] . 'Edit"']);
            }

            if (isset($_SESSION['"' . $rowSet[$i][0] . 'Edit"']))
            {
                openQuote($rowSet[$i][0]);
            }

            echo '</tr>';
        }
    }

    function updateQuote($quoteID)
    {
        $dsn = "mysql:host=courses;dbname=z2076145";
        $pdo = new PDO($dsn, "z2076145", "2005Mar16");

        $quoteSum = 0.0;

        // sum up line item values
        for ($y = 0; $y < $_SESSION['addItem' . $quoteID . 'Edit']; $y++)
        {
            $cost = 'cost' . $quoteID . ':' . $y . '';

            $quoteSum = $quoteSum + $_POST[$cost];
        }

        // update quote with new price total, contact info, and secret notes
        $quoteUpdateSQL = 'UPDATE Quotes SET price = :cost, contact = :contact, secret_notes = :secretNotes WHERE quote_id = :quoteID';
        $prep = $pdo->prepare($quoteUpdateSQL);
        $re = $prep->execute(array(':cost' => $quoteSum,
            ':contact' => $_POST['customerEmail' . $quoteID . ''],
            ':secretNotes' => $_POST['secretNotes' . $quoteID . ''],
            ':quoteID' => $quoteID)
        );

        // delete the old line items
        $deleteOldLISQL = 'DELETE FROM LineItems WHERE quote_id = :quoteID';
        $prep = $pdo->prepare($deleteOldLISQL);
        $re = $prep->execute(array(':quoteID' => $quoteID));

        // insert replacement/new line items
        for ($y = 0; $y < $_SESSION['addItem' . $quoteID . 'Edit']; $y++)
        {
            $LIDesc = 'LIDesc' . $quoteID . ':' . $y . '';
            $cost = 'cost' . $quoteID . ':' . $y . '';

            $LIInsertSQL = 'INSERT INTO LineItems Values(0, :quoteID, :LIDesc, :cost)';
            $prep = $pdo->prepare($LIInsertSQL);
            $re = $prep->execute(array(':quoteID' => $quoteID, ':LIDesc' => $_POST[$LIDesc], ':cost' => $_POST[$cost]));
        }
    }

    function openQuote($quoteID)
    {
        echo '</table>';

        // get existing quote values
        $preLIVals = getPreLIVals($quoteID);
        $preQuoteVals = getPreQuoteVals($quoteID);

        // initialize line item count with enough to fill with existing values
        if (!isset($_SESSION['addItem' . $quoteID . 'Edit']))
        {
            $_SESSION['addItem' . $quoteID . 'Edit'] = count($preLIVals);
        }

        // create text boxes initialized with existing values
        for ($i = 0; $i < $_SESSION['addItem' . $quoteID . 'Edit']; $i++)
        {
            echo '<input type="text" name="LIDesc' . $quoteID . ':' . $i . '" value = "' . $preLIVals[$i][2] . '" /> Line Item Desc';
            echo '<input type="text" name="cost' . $quoteID . ':' . $i . '" value = "' . $preLIVals[$i][3] . '"  /> Item Cost';
            echo "<br />";
        }

        echo '<input type="submit" name="addItem' . $quoteID . 'Edit" value="Add Item" />';
        echo '<input type="submit" name="removeItem' . $quoteID . 'Edit" value="Remove Item" />';
        echo '<br /><br />';

        // initialize email and secret notes with existing values
        echo '<input type="text" name="customerEmail' . $quoteID . '" value = "' . $preQuoteVals[0][0] . '" /> Customer Email';
        echo '<input type="text" name="secretNotes' . $quoteID . '" value = "' . $preQuoteVals[0][1] . '" /> Secret Notes (optional)';
        echo '<br />';

        echo '<input type="submit" name="finalizeQuote' . $quoteID . '" value="Finalize Quote" />';        
        echo '<input type="submit" name="editQuote' . $quoteID . '" value="Edit Quote" />';
        echo '<input type="submit" name="cancelEdit' . $quoteID . '" value="Cancel Edit" />';

        echo '<table>';
    }

    function getPreLIVals($quoteID)
    {
        $dsn = "mysql:host=courses;dbname=z2076145";
        $pdo = new PDO($dsn, "z2076145", "2005Mar16");

        // get existing line items for quote
        $getLISQL = 'SELECT * FROM LineItems WHERE quote_id = :quoteID';
        $prep = $pdo->prepare($getLISQL);
        $re = $prep->execute(array(':quoteID' => $quoteID));

        return $prep->fetchAll();
    }

    function getPreQuoteVals($quoteID)
    {
        $dsn = "mysql:host=courses;dbname=z2076145";
        $pdo = new PDO($dsn, "z2076145", "2005Mar16");

        // get existing contact and secret notes for quote
        $getQuoteSQL = 'SELECT contact, secret_notes FROM Quotes WHERE quote_id = :quoteID';
        $prep = $pdo->prepare($getQuoteSQL);
        $re = $prep->execute(array(':quoteID' => $quoteID));

        return $prep->fetchAll();
    }
?>