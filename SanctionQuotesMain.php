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
				
				// Connect to Legacy Database
				$dsnLegacy = "mysql:host=blitz.cs.niu.edu;dbname=csci467";
				$pdoLegacy = new PDO($dsnLegacy, "student", "student");
				$pdoLegacy->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
				
				// Get Finalized Quotes
				$rs = $pdo->query(
				"
				SELECT * FROM Quotes
				WHERE quote_status = 'finalized';"
				);
				$rows = $rs->fetchAll(PDO::FETCH_ASSOC);
				
				// Create Finalized Quotes Header
				echo "<h1>Finalized Quotes:</h1>";
				
				// Create Quote Rows
				echo "<form action=\"SanctionQuotesEdit.php\" method=\"post\">";
					echo "<table style=\"border: 1px solid; border-spacing: 20px\">";
						foreach($rows as $row)
						{
							echo "<tr>";
								for ($i = 0; $i < 3; $i++)
								{
									echo "<td>";
										// Create Quote Info Column
										if ($i == 0)
										{
											// Get Customer Name
											$rsLegacy = $pdoLegacy->prepare(
											"
											SELECT * FROM customers
											WHERE id = :customer_id;
											"
											);
											
											$rsLegacy->execute(array(
												":customer_id" => $row["customer_id"]
											));
											
											$rowLegacy = $rsLegacy->fetch(PDO::FETCH_ASSOC);
											
											echo "$row[quote_id] ($row[creation_date]): $row[sales_person] - $rowLegacy[name]";
										}
										// Create Quote Price Column
										elseif ($i == 1)
										{
											echo "$$row[price]";
										}
										// Create Quote Sanction Button Column
										elseif ($i == 2)
										{
											echo "<button type=\"submit\" name=\"quoteID\" value=\"$row[quote_id]\">Sanction Quote</button>";
										}
									echo "</td>";
								}
							echo "</tr>";
						}
					echo "</table>";
				echo "</form>";
				
				// Get Total Finalized Quotes
				$rs = $pdo->query(
				"
				SELECT COUNT(*)
				FROM Quotes
				WHERE quote_status = 'finalized';
				"
				);
				
				$totalQuotes = $rs->fetch(PDO::FETCH_ASSOC)["COUNT(*)"];
				
				// Create Total Quotes Found Header
				echo "<h2>$totalQuotes Quotes Found</h2>";
			}
			catch(PDOexception $e)
			{
				echo "Connection to database failed: " . $e->getMessage();
			}
		?>
	</body>
</html>