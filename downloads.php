<?php require_once 'engine/init.php';
include 'layout/overall/header.php'; ?>

<div class="downloads-container">
	<div class="downloads-card">
		<div class="downloads-header">
			<i class="fa fa-cloud-download-alt download-main-icon"></i>
			<h1>Downloads</h1>
			<p>Prepare-se para começar sua jornada no mundo de Pokemon Nathso.</p>
		</div>

		<div class="download-section">
			<div class="download-box">
				<h3>Cliente Oficial</h3>
				<p>Versão completa com todos os arquivos necessários para jogar sem erros.</p>
				<a href="https://updates.pokenathso.com.br/bootstrap/PokeNathso-Installer-1.0.1.exe" target="_blank"
					class="download-btn premium">
					<i class="fa fa-download"></i>
					<div class="btn-text">
						<span class="btn-title">BAIXAR POKENATHSO</span>
						<span class="btn-subtitle">Instalador Oficial (.exe)</span>
					</div>
				</a>
			</div>
		</div>

		<div class="instructions-section">
			<h2><i class="fa fa-info-circle"></i> Como jogar?</h2>
			<div class="steps-grid">
				<div class="step-item">
					<div class="step-num">1</div>
					<p>Clique no botão <strong>Baixar PokeNathso</strong> acima.</p>
				</div>
				<div class="step-item">
					<div class="step-num">2</div>
					<p>Execute o instalador e siga as etapas de instalação.</p>
				</div>
				<div class="step-item">
					<div class="step-num">3</div>
					<p>Abra o jogo através do atalho criado na sua área de trabalho.</p>
				</div>
				<div class="step-item">
					<div class="step-num">4</div>
					<p>Crie sua conta no site e divirta-se!</p>
				</div>
			</div>
		</div>

		<div class="downloads-footer">
			<p>Problemas com o download? Entre em contato com nossa <a href="support.php">equipe de suporte</a>.</p>
		</div>
	</div>
</div>

<style>
	.downloads-container {
		padding: 2rem 0;
		display: flex;
		justify-content: center;
		animation: fadeIn 0.6s ease-out;
	}

	@keyframes fadeIn {
		from {
			opacity: 0;
			transform: translateY(10px);
		}

		to {
			opacity: 1;
			transform: translateY(0);
		}
	}

	.downloads-card {
		background: var(--bg-glass);
		backdrop-filter: blur(12px);
		border: 1px solid var(--border-glass);
		border-radius: 24px;
		padding: 3.5rem;
		width: 100%;
		max-width: 800px;
		box-shadow: var(--shadow-xl);
	}

	.downloads-header {
		text-align: center;
		margin-bottom: 3rem;
	}

	.download-main-icon {
		font-size: 4rem;
		color: var(--accent-light, #3b4cca);
		margin-bottom: 1.5rem;
		text-shadow: 0 0 20px rgba(59, 76, 202, 0.3);
	}

	.downloads-header h1 {
		font-size: 2.5rem;
		margin-bottom: 0.8rem;
		border-bottom: none;
		background: linear-gradient(135deg, var(--text-main) 0%, var(--text-muted) 100%);
		-webkit-background-clip: text;
		-webkit-text-fill-color: transparent;
	}

	.downloads-header p {
		color: var(--text-muted);
		font-size: 1.1rem;
	}

	.download-section {
		display: flex;
		justify-content: center;
		margin-bottom: 4rem;
	}

	.download-box {
		text-align: center;
		background: rgba(255, 255, 255, 0.03);
		padding: 2.5rem;
		border-radius: 20px;
		border: 1px solid rgba(255, 255, 255, 0.05);
		width: 100%;
		max-width: 500px;
		transition: transform 0.3s ease;
	}

	.download-box:hover {
		transform: translateY(-5px);
		background: rgba(255, 255, 255, 0.05);
	}

	.download-box h3 {
		font-size: 1.4rem;
		margin-bottom: 0.8rem;
		color: var(--text-main);
	}

	.download-box p {
		color: var(--text-muted);
		margin-bottom: 2rem;
		font-size: 0.95rem;
	}

	.download-btn {
		display: inline-flex;
		align-items: center;
		gap: 1.5rem;
		padding: 1.2rem 2.5rem;
		border-radius: 16px;
		text-decoration: none;
		transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
		position: relative;
		overflow: hidden;
	}

	.download-btn.premium {
		background: linear-gradient(135deg, #3b4cca 0%, #2a3a8a 100%);
		color: #fff;
		box-shadow: 0 10px 25px rgba(59, 76, 202, 0.4);
	}

	.download-btn i {
		font-size: 1.8rem;
	}

	.btn-text {
		display: flex;
		flex-direction: column;
		text-align: left;
	}

	.btn-title {
		font-size: 1.2rem;
		font-weight: 800;
		letter-spacing: 1px;
	}

	.btn-subtitle {
		font-size: 0.8rem;
		opacity: 0.8;
	}

	.download-btn:hover {
		transform: scale(1.05);
		filter: brightness(1.15);
		box-shadow: 0 15px 35px rgba(59, 76, 202, 0.5);
	}

	.instructions-section {
		background: var(--form-bg);
		border-radius: 20px;
		padding: 2.5rem;
		border: 1px solid var(--border-glass);
	}

	.instructions-section h2 {
		font-size: 1.6rem;
		margin-bottom: 2rem;
		color: var(--text-main);
		border-bottom: none;
		display: flex;
		align-items: center;
		gap: 0.8rem;
	}

	.instructions-section h2 i {
		color: var(--accent-primary);
	}

	.steps-grid {
		display: grid;
		grid-template-columns: repeat(2, 1fr);
		gap: 1.5rem;
	}

	.step-item {
		display: flex;
		align-items: center;
		gap: 1rem;
		background: var(--bg-glass);
		padding: 1.2rem;
		border-radius: 12px;
		border: 1px solid var(--border-glass);
	}

	.step-num {
		background: rgba(59, 76, 202, 0.2);
		color: var(--accent-light, #3b4cca);
		width: 32px;
		height: 32px;
		border-radius: 50%;
		display: flex;
		justify-content: center;
		align-items: center;
		font-weight: 800;
		flex-shrink: 0;
	}

	.step-item p {
		color: var(--text-main);
		font-size: 0.9rem;
		margin: 0;
	}

	.downloads-footer {
		text-align: center;
		margin-top: 3rem;
		padding-top: 2rem;
		border-top: 1px solid rgba(255, 255, 255, 0.05);
		color: #777;
		font-size: 0.9rem;
	}

	.downloads-footer a {
		color: var(--accent-primary);
		text-decoration: none;
	}

	@media (max-width: 600px) {
		.steps-grid {
			grid-template-columns: 1fr;
		}

		.downloads-card {
			padding: 2.5rem 1.5rem;
		}

		.download-box {
			padding: 1.5rem;
		}
	}

	@media (max-width: 450px) {
		.download-btn {
			padding: 1rem 1.5rem;
			gap: 0.8rem;
			width: 100%;
			justify-content: center;
		}

		.btn-title {
			font-size: 1rem;
		}

		.btn-subtitle {
			font-size: 0.7rem;
		}

		.download-main-icon {
			font-size: 3rem;
		}

		.downloads-header h1 {
			font-size: 1.8rem;
		}
	}
</style>

<?php
include 'layout/overall/footer.php'; ?>