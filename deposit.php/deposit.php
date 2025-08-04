<form method="POST" action="verify_deposit.php" enctype="multipart/form-data">
  <input type="email" name="email" required>
  <input type="number" name="amount" required>
  <input type="text" name="txid" placeholder="Transaction ID" required>
  <input type="file" name="proof_image" accept="image/*" required>
  <button type="submit">Submit Proof</button>
</form>