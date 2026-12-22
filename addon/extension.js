import { ExtensionComponent } from '@fleetbase/ember-core/contracts';

export default {
    setupExtension(app, universe) {
        // Register VROOM Route Optimization
        universe.whenEngineLoaded('@fleetbase/fleetops-engine', this.registerVroom);

        // Register settings components
        universe.registerRenderableComponent('fleet-ops:template:settings:routing', new ExtensionComponent('@fleetbase/vroom-engine', 'organization/vroom-settings'));
        universe.registerRenderableComponent('fleet-ops:component:admin:routing-settings', new ExtensionComponent('@fleetbase/vroom-engine', 'admin/vroom-settings'));
    },

    /**
     * VROOM is listed as soon as Fleet-Ops loads, but its engine loads only when
     * a route is first optimized with it, not on every Fleet-Ops page.
     */
    registerVroom(fleetopsEngine, universe) {
        const routeOptimization = fleetopsEngine.lookup('service:route-optimization');
        if (!routeOptimization) {
            return;
        }

        const load = async () => {
            const vroomEngine = await universe.extensionManager.ensureEngineLoaded('@fleetbase/vroom-engine');
            const vroom = vroomEngine.lookup('service:vroom');
            if (vroom) {
                routeOptimization.register('vroom', vroom);
            }
            return vroom;
        };

        // A Fleet-Ops without lazy registration gets the engine up front, as before.
        if (typeof routeOptimization.registerLazy !== 'function') {
            return load();
        }

        routeOptimization.registerLazy('vroom', { name: 'VROOM', load });
    },
};
