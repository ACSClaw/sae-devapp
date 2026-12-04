package fr.iutblagnac.s3.configuration;

import java.util.List;

public class InfoProcessus {

    private final String pid;
    private final long soumission;
    private final long debut;
    private final long fin;
    private final List<Tranche> tranches;

    public InfoProcessus(String pid, long soumission, long debut, long fin, List<Tranche> tranches) {
        this.pid = pid;
        this.soumission = soumission;
        this.debut = debut;
        this.fin = fin;
        this.tranches = tranches;
    }

    public String getPid() {
        return pid;
    }

    public long getSoumission() {
        return soumission;
    }

    public long getDebut() {
        return debut;
    }

    public long getFin() {
        return fin;
    }

    public List<Tranche> getTranches() {
        return tranches;
    }
}