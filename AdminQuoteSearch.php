<html>
    <head>
        <title>Quote Search</title>
    </head>
    <body>
        <?php
            // keep session variables through searches and edits
            session_start();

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

            // bring previous search terms/vars and clear them if requested
            if (isset($_POST['status']))
            {
                $_SESSION['status'] = $_POST['status'];
            }
            if (isset($_POST['customerSearch']))
            {
                $_SESSION['customerSearch'] = $_POST['customerSearch'];
            }
            if (isset($_POST['name']) && $_POST['name'] != "")
            {
                $_SESSION['cName'] = $_POST['name'];
            }
            if (isset($_POST['clear']))
            {
                unset($_SESSION['cName']);
                unset($_SESSION['status']);
                unset($_SESSION['customerSearch']);
            }
            if ($_POST['name'] == "")
            {
                unset($_SESSION['cName']);
            }

            echo "<form action = '#' method = 'POST'>";

            // search bar
            if (isset($_SESSION['cName']))
            {
                echo "<input type ='text' name = 'name' value = '" . $_SESSION['cName'] . "' /> Customer Name";
            }
            else
            {
                echo "<input type ='text' name = 'name' /> Customer Name";
            }

            // status table
            echo "<h3>Status</h3>";
            if (isset($_SESSION['status']) && $_SESSION['status'] == 'ordered')
            {
                echo "<input type = 'radio' name = 'status' value = 'ordered' checked = 'checked' /> Ordered <br />";
            }
            else
            {
                echo "<input type = 'radio' name = 'status' value = 'ordered' /> Ordered <br />";
            }
            
            if (isset($_SESSION['status']) && $_SESSION['status'] == 'sanctioned')
            {
                echo "<input type = 'radio' name = 'status' value = 'sanctioned' checked = 'checked' /> Sanctioned <br />";
            }
            else
            {
                echo "<input type = 'radio' name = 'status' value = 'sanctioned' /> Sanctioned <br />";
            }

            if (isset($_SESSION['status']) && $_SESSION['status'] == 'finalized')
            {
                echo "<input type = 'radio' name = 'status' value = 'finalized' checked = 'checked' /> Finalized <br />";
            }
            else
            {
                echo "<input type = 'radio' name = 'status' value = 'finalized' /> Finalized <br />";
            }

            echo "<input type = 'submit' name = 'customerSearch' value = 'Search' />";
            echo "<input type = 'submit' name = 'clear' value = 'Clear Search' /> <br /><br />";

            // if search is in progress
            if (isset($_SESSION['customerSearch']))
            {
                // if a status filter is picked
                if (isset($_SESSION['status']))
                {
                    // if a name is searched for
                    if (isset($_SESSION['cName'])) // name + status
                    {
                        // find id that matches customer name
                        $customerSearchSQL = 'SELECT id FROM customers WHERE name = :customerName';
                        $prep = $pdo->prepare($customerSearchSQL);
                        $re = $prep->execute(array(':customerName' => $_SESSION['cName']));
                        $rows = $prep->fetchAll();

                        // if there is a name match
                        if (count($rows) > 0)
                        {
                            // find quotes from a specific customer
                            $customerID = $rows[0][0];
                            $quoteSearchSQL = 'SELECT * FROM Quotes WHERE customer_id = :customerID AND quote_status = :status';
                            $prep = $pdo->prepare($quoteSearchSQL);
                            $re = $prep->execute(array(':customerID' => $customerID, ':status' => $_SESSION['status']));
                            $rows = $prep->fetchAll();

                            // if there is a status + name match
                            if (count($rows) > 0)
                            {
                                quoteOutput($rows);                                
                            }
                            else
                            {
                                echo "<br />No matches found";
                            }
                        }
                        else
                        {
                            echo "<br />No matches found";
                        }
                    }
                    else // no name + status
                    {
                        // find quotes with a specific status
                        $sql = 'SELECT * FROM Quotes WHERE quote_status = :status';
                        $prep = $pdo->prepare($sql);
                        $re = $prep->execute(array(':status' => $_SESSION['status']));
                        $rows = $prep->fetchAll();

                        if (count($rows) > 0)
                        {
                            quoteOutput($rows);
                        }
                        else
                        {
                            echo "<br />No matches found";
                        }
                    }
                }
                else if (isset($_SESSION['cName']) && $_SESSION['cName'] != "") // name + no status
                {
                    $customerSearchSQL = 'SELECT * FROM customers WHERE name = :customerName';
                    $prep = $pdo->prepare($customerSearchSQL);
                    $re = $prep->execute(array(':customerName' => $_SESSION['cName']));
                    $rows = $prep->fetchAll();

                    if (count($rows) > 0)
                    {
                        $customerID = $rows[0][0];
                        $quoteSearchSQL = 'SELECT * FROM Quotes WHERE customer_id = :customerID';
                        $prep = $pdo->prepare($quoteSearchSQL);
                        $re = $prep->execute(array(':customerID' => $customerID));
                        $rows = $prep->fetchAll();

                        if (count($rows) > 0)
                        {
                            quoteOutput($rows);                                
                        }
                        else
                        {
                            echo "<br />No matches found";
                        }
                    }
                    else
                    {
                        echo "<br />No matches found";
                    }
                }
            }
            else // no search
            {
                $sql = 'SELECT * FROM Quotes';
                $prep = $pdo->prepare($sql);
                $re = $prep->execute();
                $rows = $prep->fetchAll();

                if (count($rows) > 0)
                {
                    quoteOutput($rows);
                }
                else
                {
                    echo "<br />No matches found";
                }
            }
        ?>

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
        echo '<th>Commission</th>';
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

            echo '<td><input type="submit" name="' . $rowSet[$i][0] . '" value = "View Line Items" /> </td>';

            if (isset($_POST[$rowSet[$i][0]]))
            {
                $_SESSION['"' . $rowSet[$i][0] . 'View"'] = "set";
            }

            if (isset($_POST['stopViewQuote' . $rowSet[$i][0] . '']))
            {
                unset($_SESSION['"' . $rowSet[$i][0] . 'View"']);
            }

            if (isset($_SESSION['"' . $rowSet[$i][0] . 'View"']))
            {
                openQuote($rowSet[$i][0]);
            }

            echo '</tr>';
        }
    }

    function openQuote($quoteID)
    {
        echo '</table>';

        // get the previous line items, email address, and quotes
        $preLIVals = getPreLIVals($quoteID);
        $preQuoteVals = getPreQuoteVals($quoteID);

        if (!isset($_SESSION['LineItem' . $quoteID . 'Count']))
        {
            $_SESSION['LineItem' . $quoteID . 'Count'] = count($preLIVals);
        }

        echo '<table>';
        echo '<tr>';
        echo '<th>Description</th>';
        echo '<th>Cost</th>';
        echo '</tr>';

        // output each line item
        for ($i = 0; $i < $_SESSION['LineItem' . $quoteID . 'Count']; $i++)
        {
            echo '<tr>';
            echo '<td>' . $preLIVals[$i][2] . '</td>';
            echo '<td>' . $preLIVals[$i][3] . '</td>';
            echo '</tr>';
        }

        echo '</table>';

        echo 'Customer Email: ' . $preQuoteVals[0][0] . ' <br />';
        echo 'Secret Notes: ' . $preQuoteVals[0][1] . ' <br />';

        echo '<input type="submit" name="stopViewQuote' . $quoteID . '" value="Stop Viewing" />';

        echo '<table>';
    }

    // get the quote's previous line items
    function getPreLIVals($quoteID)
    {
        $dsn = "mysql:host=courses;dbname=z2076145";
        $pdo = new PDO($dsn, "z2076145", "2005Mar16");

        $getLISQL = 'SELECT * FROM LineItems WHERE quote_id = :quoteID';
        $prep = $pdo->prepare($getLISQL);
        $re = $prep->execute(array(':quoteID' => $quoteID));

        return $prep->fetchAll();
    }

    // get the quote's previous description and secret notes
    function getPreQuoteVals($quoteID)
    {
        $dsn = "mysql:host=courses;dbname=z2076145";
        $pdo = new PDO($dsn, "z2076145", "2005Mar16");

        $getQuoteSQL = 'SELECT contact, secret_notes FROM Quotes WHERE quote_id = :quoteID';
        $prep = $pdo->prepare($getQuoteSQL);
        $re = $prep->execute(array(':quoteID' => $quoteID));

        return $prep->fetchAll();
    }
?>