package fr.iutblagnac.s3.configuration;

import com.flexganttfx.model.dateline.DatelineModel;
import com.flexganttfx.model.dateline.Resolution;
import com.flexganttfx.model.dateline.SimpleUnitResolution;
import com.flexganttfx.model.dateline.VirtualGrid;
import com.flexganttfx.model.util.SimpleUnit;

import java.time.DayOfWeek;
import java.time.Instant;
import java.time.ZoneId;

public class TickDatelineModel extends DatelineModel<SimpleUnit> {

    public TickDatelineModel() {
        setScaleCount(1);

        for (SimpleUnit unit : SimpleUnit.values()) {
            addResolution(new TickResolution(unit));
        }
    }

    @Override
    public SimpleUnit nextTemporalUnit(SimpleUnit unit) {
        int ordinal = unit.ordinal();
        if (ordinal < SimpleUnit.values().length - 1) {
            return SimpleUnit.values()[ordinal + 1];
        }
        return null;
    }

    private static class TickResolution extends Resolution<SimpleUnit> {
        private final SimpleUnitResolution delegate;

        public TickResolution(SimpleUnit unit) {
            super(unit, "", 1);
            this.delegate = new SimpleUnitResolution(unit, "", 1);
        }

        @Override
        public String format(Instant instant, ZoneId zoneId) {
            return Long.toString(instant.toEpochMilli());
        }

        @Override
        public Instant truncate(Instant temporal, ZoneId zoneId, DayOfWeek firstDayOfWeek) {
            return delegate.truncate(temporal, zoneId, firstDayOfWeek);
        }

        @Override
        public Instant increment(Instant instant, ZoneId zoneId) {
            return delegate.increment(instant, zoneId);
        }

        @Override
        public Instant decrement(Instant instant, ZoneId zoneId) {
            return delegate.decrement(instant, zoneId);
        }

        @Override
        public VirtualGrid<SimpleUnit> createGrid() {
            return delegate.createGrid();
        }
    }
}