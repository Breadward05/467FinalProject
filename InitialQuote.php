<?php
    // redirect to quote finalize page
    if (isset($_POST['quoteRedir']))
    {
        header('Location: QuoteFinalize.php');
    }
?>

<html>
    <head>
        <title>Quote Initialization</title>
    </head>
    <body>
        <?php
            // keep session variables through searches and edits
            session_start();

            // connect to db
            try
            {
                $dsn = "mysql:host=blitz.cs.niu.edu;mysql:port=3306;dbname=csci467";
                $pdo = new PDO($dsn, "student", "student");
            }
            catch(PDOexception $err)
            {
                echo "Failure connecting to database: " . $err->getMessage();
            }

            // moves POST value into persistent variable
            if (isset($_POST['name']) && $_POST['name'] != "")
            {
                $_SESSION["customerName"] = $_POST['name'];
            }

            // clear search
            if(isset($_POST['clear']) || $_POST['name'] == "")
            {
                unset($_SESSION['customerName']);
            }
        ?>

        <form action = '#' method='POST'>

        <input type = 'submit' name = 'quoteRedir' value = 'QuotePage' />

        <br /><br />

        <!-- search bar -->

        <?php
            if (isset($_SESSION['customerName']))
            {
                echo "<input type ='text' name = 'name' value = '" . $_SESSION['customerName'] . "' /> Customer Name";
            }
            else
            {
                echo "<input type ='text' name = 'name' /> Customer Name";
            }
        ?>

        <br />
        <input type = 'submit' name = 'customerName' value = 'Search' />
        <input type = 'submit' name = 'clear' value = 'Clear Search' />

        <?php
            
            // if user searches
            if(isset($_SESSION['customerName']) && $_SESSION['customerName'] != "")
            {
                // find all customers who have the name that was searched
                $sql = 'SELECT * FROM customers WHERE :name = name';
                $prep = $pdo->prepare($sql);
                $re = $prep->execute(array(':name' => $_SESSION['customerName']));
                $rows = $prep->fetchAll();

                customerOutput($rows);
            }
            else
            {
                $sql = 'SELECT * FROM customers';
                $prep = $pdo->prepare($sql);
                $re = $prep->execute();
                $rows = $prep->fetchAll();

                customerOutput($rows);
            }
        ?>

        </form>
    </body>
</html>

<?php
    function customerOutput($rows)
    {
        // table start and table headers
        echo '<table>';
        echo '<tr>';
        echo '<th>ID</th>';
        echo '<th>Name</th>';
        echo '<th>City</th>';
        echo '<th>Street</th>';
        echo '<th>Contact</th>';
        echo '</tr>';

        outputRows($rows);

        echo '</table>';
    }

    function outputRows($rowSet)
    {
        // for every customer
        for ($i = 0; $i < count($rowSet); $i++)
        {
            echo '<tr>';
            // output each cell
            for ($y = 0; $y < count($rowSet[$i]); $y++)
            {
                echo '<td>' . $rowSet[$i][$y] . '</td>';
            }

            echo '<td><input type="submit" name="' . $rowSet[$i][0] . '" value = "Start Quote" /> </td>';

            if (isset($_POST[$rowSet[$i][0]]))
            {
                $_SESSION['"' . $rowSet[$i][0] . '"'] = "set";
            }

            // initialize line item count
            if (!isset($_SESSION['addItem' . $rowSet[$i][0] . '']))
            {
                $_SESSION['addItem' . $rowSet[$i][0] . ''] = 1;
            }

            // increment line item count
            if (isset($_POST['addItem' . $rowSet[$i][0] . '']))
            {
                $_SESSION['addItem' . $rowSet[$i][0] . '']++;
            }

            // decrement line item count
            if (isset($_POST['removeItem' . $rowSet[$i][0] . '']))
            {
                $_SESSION['addItem' . $rowSet[$i][0] . '']--;
            }

            if (isset($_POST['cancelQuote' . $rowSet[$i][0] . '']))
            {
                unset($_SESSION['"' . $rowSet[$i][0] . '"']);
            }

            if (isset($_POST['submitQuote' . $rowSet[$i][0] .'']))
            {
                $dsn = "mysql:host=courses;dbname=z2076145";
                $pdo = new PDO($dsn, "z2076145", "2005Mar16");

                $quoteSum = 0.0;

                // sum up line item cost
                for ($y = 0; $y < $_SESSION['addItem' . $rowSet[$i][0] . '']; $y++)
                {
                    $cost = 'cost' . $rowSet[$i][0] . ':' . $y . '';

                    $quoteSum = $quoteSum + $_POST[$cost];
                }

                $quoteInsertSQL = 'INSERT INTO Quotes VALUES(null, \'ordered\', CURRENT_DATE(), :user, :customer, :cost, :contact, :secretNotes, 0)';
                $prep = $pdo->prepare($quoteInsertSQL);
                $re = $prep->execute(array(
                 ':user' => $_SESSION['username'],
                 ':customer' => $rowSet[$i][0], 
                 ':cost' => $quoteSum,
                 ':secretNotes' => $_POST['secretNotes' . $rowSet[$i][0] . ''],
                 ':contact' => $_POST['customerEmail' . $rowSet[$i][0] . ''])
                );

                // get inserted id
                $quoteIDSQL = 'SELECT LAST_INSERT_ID()';
                $prep = $pdo->prepare($quoteIDSQL);
                $re = $prep->execute();
                $quoteID = $prep->fetchColumn();

                for ($z = 0; $z < $_SESSION['addItem' . $rowSet[$i][0] . '']; $z++)
                {
                    // get line item description and cost for each line item
                    $LIDesc = 'LIDesc' . $rowSet[$i][0] . ':' . $z . '';
                    $cost = 'cost' . $rowSet[$i][0] . ':' . $z . '';

                    // insert each line item into LineItems
                    $LIInsertSQL = 'INSERT INTO LineItems Values(0, :quoteID, :LIDesc, :cost)';
                    $prep = $pdo->prepare($LIInsertSQL);
                    $re = $prep->execute(array(':quoteID' => $quoteID, ':LIDesc' => $_POST[$LIDesc], ':cost' => $_POST[$cost]));
                }

                unset($_POST['submitQuote' . $rowSet[$i][0] .'']);
                unset($_SESSION['"' . $rowSet[$i][0] . '"']);
            }

            if (isset($_SESSION['"' . $rowSet[$i][0] . '"']))
            {
                openQuote($rowSet[$i][0]);
            }

            echo '</tr>';
        }
    }

    function openQuote($customerID)
    {
        echo '</table>';

        // shows a new line item slot for each line item slot requested by the user
        for ($i = 0; $i < $_SESSION['addItem' . $customerID . '']; $i++)
        {
            echo '<input type="text" name="LIDesc' . $customerID . ':' . $i . '" /> Line Item Desc';
            echo '<input type="text" name="cost' . $customerID . ':' . $i . '" /> Item Cost';
            echo "<br />";
        }

        echo '<input type="submit" name="addItem' . $customerID . '" value="Add Item" />';
        echo '<input type="submit" name="removeItem' . $customerID . '" value="Remove Item" />';
        echo '<br /><br />';

        echo '<input type="text" name="customerEmail' . $customerID . '" /> Customer Email';
        echo '<input type="text" name="secretNotes' . $customerID . '" /> Secret Notes (optional)';
        echo '<br />';

        echo '<input type="submit" name="submitQuote' . $customerID . '" value="Submit Quote" />';
        echo '<input type="submit" name="cancelQuote' . $customerID . '" value="Cancel Quote" />';

        echo '<table>';
    }
?>