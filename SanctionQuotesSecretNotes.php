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
				
				// Update Secret Notes
				$rs = $pdo->prepare(
				"
				UPDATE Quotes
				SET secret_notes = :secret_notes
				WHERE quote_id = :quote_id;
				"
				);
				
				$rs->execute(array(
					":secret_notes" => $_POST["secretNotes"],
					":quote_id" => $_POST["quoteID"]
				));
				
				// Create Success Message Header
				echo "<h1>Successfully Updated Secret Notes</h1>";
				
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