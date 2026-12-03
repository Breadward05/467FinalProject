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
				
				// Percent Discount
				if ($_POST["discountType"] == "percent")
				{
					// Prepare Percent Discount
					$rs = $pdo->prepare(
					"
					UPDATE Quotes
					SET price = price * (1 - :discount / 100)
					WHERE quote_id = :quote_id;
					"
					);
				}
				// Amount Discount
				elseif ($_POST["discountType"] == "amount")
				{
					// Prepare Amount Discount
					$rs = $pdo->prepare(
					"
					UPDATE Quotes
					SET price = price - :discount
					WHERE quote_id = :quote_id;
					"
					);
				}
				
				// Execute Discount
				$rs->execute(array(
					":discount" => $_POST["discount"],
					":quote_id" => $_POST["quoteID"]
				));
				
				// Create Success Message Header
				echo "<h1>Successfully Applied Discount</h1>";
				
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