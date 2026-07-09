// dashboard.js - для админки

import SortableTreeController from "./controllers/sortable_tree_controller";

// Регистрируем плагин в системе Stimulus Orchid
application.register("sortable-tree", SortableTreeController);
