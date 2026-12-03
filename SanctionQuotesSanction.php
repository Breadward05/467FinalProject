<html>
	<head><title>Sanction Quotes</title></head>
	<body>
		<?php
			try
			{
				// Connect to Database
				$dsn = "mysql:host=courses;dbname=z2076145";
				$pdo = new PDO($dsn, "z2076145", "2005Mar16");
				$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
				
				// Update Quote Status to Sanctioned
				$rs = $pdo->prepare(
				"
				UPDATE Quotes
				SET quote_status = 'sanctioned'
				WHERE quote_id = :quote_id;
				"
				);
				
				$rs->execute(array(
					":quote_id" => $_POST["quoteID"]
				));
				
				// Create Success Message Header
				echo "<h1>Successfully Sanctioned Quote and Emailed Customer</h1>";
				
				// Create Return to Home Page Button
				echo "<form action=\"SanctionQuotesMain.php\" method=\"post\">";
					echo "<button type=\"submit\">Return to Home Page</button>";
				echo "</form>";
			}
			catch(PDOexception $e)
			{
				echo "Connection to database failed: " . $e->getMessage();
			}
		?>
	</body>
</html>