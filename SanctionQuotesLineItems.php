<html>
	<head><title>Sanction Quotes</title></head>
	<body>
		<?php
			try
			{
				// Connect to Database
				$dsn = "mysql:host=courses;dbname=z2066571";
				$pdo = new PDO($dsn, "z2066571", "2005Jan19");
				$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
				
				// New Line Item
				if ($_POST["lineItemAction"] == "new")
				{
					// Insert New Line Item
					$rs = $pdo->prepare(
					"
					INSERT INTO LineItems (quote_id) VALUES (:quote_id);
					"
					);
					
					$rs->execute(array(
						":quote_id" => $_POST["quoteID"]
					));
					
					// Create Success Message Header
					echo "<h1>Successfully Created New Line Item</h1>";
				}
				// Update Line Item
				elseif ($_POST["lineItemAction"] == "update")
				{
					// Get Previous Line Item Price
					$rs = $pdo->prepare(
					"
					SELECT cost FROM LineItems
					WHERE line_item_id = :line_item_id;"
					);
					
					$rs->execute(array(
						":line_item_id" => $_POST["lineItemID"]
					));
					
					$prevItemPrice = $rs->fetch(PDO::FETCH_ASSOC)["cost"];
					
					// Update Line Item
					$rs = $pdo->prepare(
					"
					UPDATE LineItems
					SET description = :description, cost = :cost
					WHERE line_item_id = :line_item_id;
					"
					);
					
					$rs->execute(array(
						":description" => $_POST["itemDescription"],
						":cost" => $_POST["itemCost"],
						":line_item_id" => $_POST["lineItemID"]
					));
					
					// Check if Line Item Price Changed
					if ($prevItemPrice != $_POST["itemCost"])
					{
						// Get Sum of All Line Items
						$rs = $pdo->prepare(
						"
						SELECT SUM(cost)
						FROM LineItems
						WHERE quote_id = :quote_id;
						"
						);
						
						$rs->execute(array(
							":quote_id" => $_POST["quoteID"]
						));
						
						$lineItemsTotal = $rs->fetch(PDO::FETCH_ASSOC)["SUM(cost)"];
						
						// Update Quote Price
						$rs = $pdo->prepare(
						"
						UPDATE Quotes
						SET price = :price
						WHERE quote_id = :quote_id;
						"
						);
						
						$rs->execute(array(
							":price" => $lineItemsTotal,
							":quote_id" => $_POST["quoteID"]
						));
					}
					
					// Create Success Message Header
					echo "<h1>Successfully Updated Line Item</h1>";
				}
				// Delete Line Item
				elseif ($_POST["lineItemAction"] == "delete")
				{
					// Delete Line Item
					$rs = $pdo->prepare(
					"
					DELETE FROM LineItems
					WHERE line_item_id = :line_item_id;
					"
					);
					
					$rs->execute(array(
						":line_item_id" => $_POST["lineItemID"]
					));
					
					// Get Sum of All Line Items
					$rs = $pdo->prepare(
					"
					SELECT SUM(cost)
					FROM LineItems
					WHERE quote_id = :quote_id;
					"
					);
					
					$rs->execute(array(
						":quote_id" => $_POST["quoteID"]
					));
					
					$lineItemsTotal = $rs->fetch(PDO::FETCH_ASSOC)["SUM(cost)"];
					
					// Check if No Line Items Left
					if ($lineItemsTotal == null)
					{
						// Set Quote Price to 0 Instead of Null
						$lineItemsTotal = 0;
					}
					
					// Update Quote Price
					$rs = $pdo->prepare(
					"
					UPDATE Quotes
					SET price = :price
					WHERE quote_id = :quote_id;
					"
					);
					
					$rs->execute(array(
						":price" => $lineItemsTotal,
						":quote_id" => $_POST["quoteID"]
					));
					
					// Create Success Message Header
					echo "<h1>Successfully Deleted Line Item</h1>";
				}
				
				// Create Return to Quote Button
				echo "<form action=\"SanctionQuotesEdit.php\" method=\"post\">";
					echo "<button type=\"submit\" name=\"quoteID\" value=\"$_POST[quoteID]\">Return to Quote</button>";
				echo "</form>";
			}
			catch(PDOexception $e)
			{
				echo "Connection to database failed: " . $e->getMessage();
			}
		?>
	</body>
</html>