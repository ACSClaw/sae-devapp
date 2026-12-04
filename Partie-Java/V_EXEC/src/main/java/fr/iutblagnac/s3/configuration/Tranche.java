package fr.iutblagnac.s3.configuration;

import com.flexganttfx.model.activity.MutableActivityBase;

import java.time.Instant;

public class Tranche extends MutableActivityBase<String> {
    public enum Type { EXECUTION, ATTENTE, SOUMISSION }

    private final Type type;
    private final String algo;
    private final String processus;
    private final long debutTick;
    private final long finTick;

    public Tranche(Type type, String algo, String processus, String label, long debutTick, long finTick) {
        this.type = type;
        this.algo = algo;
        this.processus = processus;
        this.debutTick = debutTick;
        this.finTick = finTick;
        setName(label);
        setStartTime(Instant.EPOCH.plusMillis(debutTick));
        setEndTime(Instant.EPOCH.plusMillis(finTick));
    }

    public Type getType() {
        return type;
    }

    public long getDebutTick() {
        return debutTick;
    }

    public long getFinTick() {
        return finTick;
    }

    public String formaterInfobulle() {
        long duree = finTick - debutTick;
        String unite = (duree <= 1) ? "tick" : "ticks";
        return switch (type) {
            case EXECUTION -> String.format(
                    "%s — %s\nExécution — %s\nIntervalle : t = %d → %d\nDurée : %d %s",
                    algo, processus, getName(), debutTick, finTick, duree, unite
            );
            case ATTENTE -> String.format(
                    "%s — %s\nAttente (file prête)\nIntervalle : t = %d → %d\nDurée : %d %s",
                    algo, processus, debutTick, finTick, duree, unite
            );
            case SOUMISSION -> String.format(
                    "%s — %s\nSoumission du processus\nArrivée : t = %d",
                    algo, processus, debutTick
            );
        };
    }
}