<h1>Container tracking</h1>
<p>Sign in with your staff username.</p>
<?php echo $this->Form->create(null); ?>
	<label>Username<input name="username" required autocomplete="username"></label>
	<label>Password<input name="password" type="password" required autocomplete="current-password"></label>
	<button type="submit">Sign in</button>
<?php echo $this->Form->end(); ?>
