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
				
				// Connect to Legacy Database
				$dsnLegacy = "mysql:host=blitz.cs.niu.edu;dbname=csci467";
				$pdoLegacy = new PDO($dsnLegacy, "student", "student");
				$pdoLegacy->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
				
				// Get Quote
				$rs = $pdo->prepare(
				"
				SELECT * FROM Quotes
				WHERE quote_id = :quote_id;
				"
				);
				
				$rs->execute(array(
					":quote_id" => $_POST["quoteID"]
				));
				
				$quoteRow = $rs->fetch(PDO::FETCH_ASSOC);
				
				// Get Line Items
				$rs = $pdo->prepare(
				"
				SELECT * FROM LineItems
				WHERE quote_id = :quote_id;
				"
				);
				
				$rs->execute(array(
					":quote_id" => $_POST["quoteID"]
				));
				
				$lineItemRows = $rs->fetchAll(PDO::FETCH_ASSOC);
				
				// Get Customer Info
				$rsLegacy = $pdoLegacy->prepare(
				"
				SELECT * FROM customers
				WHERE id = :customer_id;
				"
				);
				
				$rsLegacy->execute(array(
					":customer_id" => $quoteRow["customer_id"]
				));
				
				$customerRow = $rsLegacy->fetch(PDO::FETCH_ASSOC);
				
				// Create Customer Name Header
				echo "<h1>Order From: $customerRow[name]</h1>";
				
				// Create Customer and Quote Info Paragraph
				echo "<p>
				$customerRow[street]<br>
				$customerRow[city]<br>
				$customerRow[contact]<br>
				Fullfilled On: $quoteRow[quote_status]<br>
				Commission: $quoteRow[commission]
				</p>";
				
				// Create Customer Email Paragraph
				echo "<p>Email: $quoteRow[contact]</p>";
				
				// Create Line Items Header
				echo "<h2>Line Items:</h2>";
				
				// Create New Line Item Button
				echo "<form action=\"SanctionQuotesLineItems.php\" method=\"post\">";
					echo "<input type=\"hidden\" name=\"quoteID\" value=\"$_POST[quoteID]\">";
					echo "<button type=\"submit\" name=\"lineItemAction\" value=\"new\">New Item</button>";
				echo "</form>";
				
				// Create Line Item Rows
				echo "<table>";
					foreach($lineItemRows as $lineItemRow)
					{
						echo "<form action=\"SanctionQuotesLineItems.php\" method=\"post\">";
							echo "<input type=\"hidden\" name=\"quoteID\" value=\"$_POST[quoteID]\">";
							echo "<input type=\"hidden\" name=\"lineItemID\" value=\"$lineItemRow[line_item_id]\">";
						
							echo "<tr>";
								for ($i = 0; $i < 4; $i++)
								{
									echo "<td>";
										// Create Line Item Description Textbox
										if ($i == 0)
										{
											echo "<input type=\"text\" name=\"itemDescription\" value=\"$lineItemRow[description]\">";
										}
										// Create Line Item Price Textbox
										elseif ($i == 1)
										{
											echo "<input type=\"text\" name=\"itemCost\" value=\"$lineItemRow[cost]\">";
										}
										// Create Line Item Update Button
										elseif ($i == 2)
										{
											echo "<button type=\"submit\" name=\"lineItemAction\" value=\"update\">Update</button>";
										}
										// Create Line Item Delete Button
										elseif ($i == 3)
										{
											echo "<button type=\"submit\" name=\"lineItemAction\" value=\"delete\">Delete</button>";
										}
									echo "</td>";
								}
							echo "</tr>";
						echo "</form>";
					}
				echo "</table>";
				
				// Create Secret Notes Header
				echo "<h2>Secret Notes:</h2>";
				
				// Create Secret Notes Textbox and Update Button
				echo "<form action=\"SanctionQuotesSecretNotes.php\" method=\"post\">";
					echo "<input type=\"text\" name=\"secretNotes\" value=\"$quoteRow[secret_notes]\">";
					echo " ";
					echo "<button type=\"submit\" name=\"quoteID\" value=\"$_POST[quoteID]\">Update</button>";
				echo "</form>";
				
				// Create Discount Section
				echo "<form action=\"SanctionQuotesDiscount.php\" method=\"post\">";
					// Create Discount Label
					echo "<label>Discount:</label>";
					echo " ";
					
					// Create Discount Textbox
					echo "<input type=\"text\" name=\"discount\" value=\"0\">";
					echo " ";
					
					// Create Discount Apply Button
					echo "<button type=\"submit\" name=\"quoteID\" value=\"$_POST[quoteID]\">Apply</button>";
					echo " ";
					
					// Create Percent Discount Radio Button
					echo "<input type=\"radio\" name=\"discountType\" value=\"percent\" checked>";
					echo " ";
					
					// Create Percent Discount Label
					echo "<label>Percent</label>";
					echo " ";
					
					// Create Amount Discount Radio Button
					echo "<input type=\"radio\" name=\"discountType\" value=\"amount\">";
					echo " ";
					
					// Create Amount Discount Label
					echo "<label>Amount</label>";
				echo "</form>";
				
				// Create Quote Price Paragraph
				echo "<p>Amount: $$quoteRow[price]</p>";
				
				// Create Return to Home Page Button
				echo "<form action=\"SanctionQuotesMain.php\" method=\"post\">";
					echo "<button type=\"submit\">Return to Home Page</button>";
				echo "</form>";
				
				// Create Sanction Quote Button and Label
				echo "<form action=\"SanctionQuotesSanction.php\" method=\"post\">";
					echo "<label>Sanction Quote and Email Customer:</label>";
					echo " ";
					echo "<button type=\"submit\" name=\"quoteID\" value=\"$_POST[quoteID]\">Sanction Quote</button>";
				echo "</form>";
			}
			catch(PDOexception $e)
			{
				echo "Connection to database failed: " . $e->getMessage();
			}
		?>
	</body>
</html>