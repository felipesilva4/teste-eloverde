FROM lscr.io/linuxserver/mysql-workbench:8.0.47-ls95

# Workbench queries the distribution and Selkies compares persistent settings on startup.
RUN pacman -Sy --noconfirm --needed lsb-release diffutils \
    && pacman -Scc --noconfirm \
    && rm -rf /var/lib/pacman/sync/*
