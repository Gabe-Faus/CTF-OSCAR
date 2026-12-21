#criando a imagem do docker e a variavel de ambiente env
FROM ubuntu:22.04

ENV DEBIAN_FRONTEND=noninteractive

# Instalação dos serviços que quero que estejam presentes na máquina
# aqui eu posso baixar quais são os seriços que estejam disponíveis na mq
RUN apt-get update && apt-get install -y \
    # baixando o apache
    apache2 \ 
    # baixando o ssh
    openssh-server \ 
    # baixando o ftp
    vsftpd \ 
    # instala o utilitario do supervisor
    supervisor \  
    # baixando a biblioteca pra php
    libapache2-mod-php \ 
    # pacote que inclui os utilitário de rede para descoberta
    net-tools \ 
    # permite que rode comandos como root dentro do container
    sudo \ 
     # baixando a biblioteca pra python 
    python3 \
    # baixando o net-cat
    netcat-traditional \
    # baixando o steghide
    steghide \
    # Esse comando serve pra deixar o docker mais leve removendo os arquivos
    # de índice gerados pelo apt-get
    && rm -rf /var/lib/apt/lists/*

# criando as pastas de SSH e  Supervisor
RUN mkdir -p /var/run/sshd /var/log/supervisor


# Aqui vou criar os usuários
RUN useradd -m -s /bin/bash Guest && \
    echo "Guest:Gu35t0" | chpasswd

# Aqui dou a permissão do Guest pro www-data mexer no terminal
RUN usermod -aG Guest www-data

# Aqui eu crio o root e dou permissão de escrita só pra ele
RUN chown -R root:root /var/www/html && \
    find /var/www/html -type d -exec chmod 755 {} \; && \
    find /var/www/html -type f -exec chmod 644 {} \;


# Aqui eu crio a home do Guest, que vai ser onde o secret vai ficar
RUN mkdir -p /home/Guest/secret  

# Vou colocar arquivos dentro do Guest
COPY credentials/credentials.jpg /home/Guest/secret/credentials.jpg

# Aqui eu dou acesso a tudo pro Guest, entra e le mas os outros usuarios não conseguem
RUN chown -R Guest:Guest /home/Guest && \
    find /home/Guest -type d -exec chmod 750 {} \; && \
    find /home/Guest -type f -exec chmod 640 {} \;


# Configuração do servidor web
# aqui estamos apagando todo o conteúdo padrão que vem com o apache
RUN rm -rf /var/www/html/*

# agora vamos copiar os arquivos da aplicação que definimos em ctf.conf
COPY web/ /var/www/html/
COPY config/ctf.conf /etc/apache2/sites-available/ctf.conf

RUN a2enmod php8.1 rewrite && a2dissite 000-default.conf && a2ensite ctf.conf

# Exposição das portas 
EXPOSE 2121 2222 8080

# Supervisor de processos
# o supervisor age como um gerenciador dos outros processos, ele assume como o
# primeiro processo PID 1 e ele se encarrega de manter os outros serviços
# funcioando, se eles cairem ele poe eles de volta
COPY config/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Comando de inicialização
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]