import { createContext } from 'react';

/**
 * The name of the toolbar control that is its one stop in the tab order
 * (A11Y-05). Every other control is reached from it with the arrow keys.
 */
export const ToolbarContext = createContext<string>('');
